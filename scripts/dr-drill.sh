#!/usr/bin/env bash
# Restore drill (B19.3, ADR 0099; runbook docs/operations/dr-plan.md).
#
# Backs up the database, "loses" it, restores the copy into a new database and
# proves it complete, timing each step. Writes the recovery time (RTO) and data
# lost (RPO) to backup_runs, and fails if the copy is incomplete or recovery
# took longer than the plan allows.
#
#   scripts/dr-drill.sh                 the database in apps/platform's DB_* settings
#   DR_EXACT=1 scripts/dr-drill.sh      nothing writes meanwhile: every count must match
#   DR_KEEP=1 scripts/dr-drill.sh       keep the restored database to look at
#
# Settings (environment):
#   DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD   the app's database and role
#   DR_PG_USER DR_PG_PASSWORD   a role that can create databases and bypasses row-level
#                               security (a dump by the app's role would silently skip
#                               rows: every tenant table forces RLS)
#   PG_TOOLS_IMAGE              run pg_dump/pg_restore/psql from this Docker image
#                               (their version must be at least the server's)
#   DR_RTO_SECONDS DR_RPO_SECONDS   the plan's limits (3600 and 300)
set -euo pipefail

root="$(cd "$(dirname "$0")/.." && pwd)"
app="$root/apps/platform"
: "${DB_HOST:=127.0.0.1}" "${DB_PORT:=5432}" "${DB_DATABASE:?DB_DATABASE is required}" "${DB_USERNAME:?DB_USERNAME is required}" "${DB_PASSWORD:?DB_PASSWORD is required}"
: "${DR_PG_USER:=$DB_USERNAME}" "${DR_PG_PASSWORD:=$DB_PASSWORD}"
: "${DR_RTO_SECONDS:=3600}" "${DR_RPO_SECONDS:=300}"
restore_db="${DB_DATABASE}_drill"
work="$(mktemp -d)"
chmod 755 "$work"

pg() {
  local tool="$1"
  shift
  if [[ -n "${PG_TOOLS_IMAGE:-}" ]]; then
    docker run --rm --network host -e PGPASSWORD="$DR_PG_PASSWORD" -v "$work:$work" "$PG_TOOLS_IMAGE" "$tool" -h "$DB_HOST" -p "$DB_PORT" -U "$DR_PG_USER" "$@"
  else
    PGPASSWORD="$DR_PG_PASSWORD" "$tool" -h "$DB_HOST" -p "$DB_PORT" -U "$DR_PG_USER" "$@"
  fi
}
artisan() { (cd "$app" && php artisan "$@"); }
now() { date +%s.%N; }
seconds() { awk -v a="$1" -v b="$2" 'BEGIN { printf "%d", b - a + 0.5 }'; }
cleanup() {
  if [[ "${DR_KEEP:-0}" != 1 ]]; then
    pg psql -d postgres -qc "drop database if exists \"$restore_db\"" > /dev/null 2>&1 || true
  fi
  rm -rf "$work"
}
trap cleanup EXIT

echo "== Restore drill: $DB_DATABASE on $DB_HOST:$DB_PORT"

bypass="$(pg psql -d "$DB_DATABASE" -tAc "select rolsuper or rolbypassrls from pg_roles where rolname = current_user")"
if [[ "$bypass" != t ]]; then
  echo "✘ $DR_PG_USER can't bypass row-level security, so its backup would leave rows out. Set DR_PG_USER to a role with BYPASSRLS." >&2
  exit 1
fi

started_iso="$(date -u +%FT%TZ)"
artisan reos:dr:fingerprint --out="$work/before.json" > /dev/null

# 1. Back up. The copy holds everything up to the moment the dump starts.
snapshot=$(now)
pg pg_dump -d "$DB_DATABASE" -Fc --no-owner --no-acl -f "$work/reos.dump"
backed_up=$(now)
size=$(stat -c %s "$work/reos.dump")
echo "Backup: $(seconds "$snapshot" "$backed_up") s, $((size / 1024)) KiB"

# 2. The disaster. From here, the clock runs until the copy is proven.
disaster=$(now)

# 3. Restore into a new database. The restore runs as the admin role: with
#    row-level security forced, the app's own role can't even validate the
#    foreign keys it adds. Then everything goes to the app's role, as in production.
if [[ ! "$DB_USERNAME" =~ ^[a-z_][a-z0-9_]*$ ]]; then
  echo "✘ Unexpected role name: $DB_USERNAME" >&2
  exit 1
fi
pg psql -d postgres -qc "drop database if exists \"$restore_db\"" > /dev/null 2>&1
pg psql -d postgres -qc "create database \"$restore_db\" owner \"$DB_USERNAME\"" > /dev/null
pg pg_restore -d "$restore_db" --no-owner --no-acl --exit-on-error -j 4 "$work/reos.dump"
pg psql -d "$restore_db" -v ON_ERROR_STOP=1 -qc "
  do \$\$ declare r record; begin
    execute format('alter schema public owner to %I', '$DB_USERNAME');
    for r in select format('alter table %I.%I owner to %I', schemaname, tablename, '$DB_USERNAME') as q from pg_tables where schemaname = 'public' loop execute r.q; end loop;
    for r in select format('alter view %I.%I owner to %I', schemaname, viewname, '$DB_USERNAME') as q from pg_views where schemaname = 'public' loop execute r.q; end loop;
    for r in select format('alter materialized view %I.%I owner to %I', schemaname, matviewname, '$DB_USERNAME') as q from pg_matviews where schemaname = 'public' loop execute r.q; end loop;
    for r in select format('alter sequence %I.%I owner to %I', sequence_schema, sequence_name, '$DB_USERNAME') as q from information_schema.sequences s
      where sequence_schema = 'public' and not exists (select 1 from pg_depend d join pg_class c on c.oid = d.objid where c.relname = s.sequence_name and d.deptype in ('a', 'i')) loop execute r.q; end loop;
    for r in select format('alter function %s owner to %I', p.oid::regprocedure, '$DB_USERNAME') as q from pg_proc p join pg_namespace n on n.oid = p.pronamespace
      where n.nspname = 'public' and not exists (select 1 from pg_depend d where d.objid = p.oid and d.deptype = 'e') loop execute r.q; end loop;
  end \$\$;" > /dev/null

# 4. Prove it: every table and row, the schema at the same migration, tenant isolation in force.
exact=()
[[ "${DR_EXACT:-0}" == 1 ]] && exact=(--exact)
DB_DATABASE="$restore_db" artisan reos:dr:verify "$work/before.json" "${exact[@]}"
pending="$(DB_DATABASE="$restore_db" artisan migrate:status | grep -c Pending || true)"
if [[ "$pending" != 0 ]]; then
  echo "✘ The restored schema has $pending pending migrations." >&2
  exit 1
fi
DB_DATABASE="$restore_db" artisan reos:tenancy:check > /dev/null
recovered=$(now)

rto=$(seconds "$disaster" "$recovered")
rpo=$(seconds "$snapshot" "$disaster")
tables=$(grep -c '"rows"' "$work/before.json")
echo "Recovered in $rto s (plan: under $DR_RTO_SECONDS s). Data lost: $rpo s of writes (plan: under $DR_RPO_SECONDS s)."

ok=1
if ((rto > DR_RTO_SECONDS || rpo > DR_RPO_SECONDS)); then ok=0; fi
failed=()
[[ $ok == 1 ]] || failed=(--failed)
artisan reos:backup:record drill "${failed[@]}" --started="$started_iso" --size="$size" --location="local:$restore_db" \
  --detail="{\"rto_seconds\": $rto, \"rpo_seconds\": $rpo, \"tables\": $tables, \"exact\": ${DR_EXACT:-0}}" > /dev/null

if [[ $ok != 1 ]]; then
  echo "✘ Outside the plan's limits." >&2
  exit 1
fi
echo "✔ Drill passed."
