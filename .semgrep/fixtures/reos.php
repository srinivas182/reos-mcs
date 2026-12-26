<?php

// Fixtures for `semgrep --test .semgrep`: each rule must fire on "ruleid" lines and stay quiet on "ok" lines.

// ruleid: reos.php.raw-sql-with-variables
DB::select("select * from users where email = '$email'");
// ruleid: reos.php.raw-sql-with-variables
$query->whereRaw('name = '.$name);
// ok: reos.php.raw-sql-with-variables
DB::select('select * from users where email = ?', [$email]);
// ok: reos.php.raw-sql-with-variables
$http->delete(self::API.'/items/'.$id);

// ruleid: reos.php.code-execution
shell_exec($command);
// ruleid: reos.php.unserialize
unserialize($payload);
// ok: reos.php.unserialize
unserialize($payload, ['allowed_classes' => false]);
// ruleid: reos.php.extract
extract($request->all());
// ruleid: reos.php.tls-verification-off
Http::withoutVerifying()->get($url);
// ruleid: reos.php.weak-random-for-secrets
$code = mt_rand(100000, 999999);
// ruleid: reos.php.mass-assignment-from-request
User::create($request->all());
// ok: reos.php.mass-assignment-from-request
User::create($request->validated());
// ruleid: reos.php.open-redirect
return redirect()->away($request->input('next'));
