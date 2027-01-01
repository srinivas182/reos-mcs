"""Curriculum v6 outline: 14 units, 42 lessons, the 2-week plan (16–18 hours)."""
import json, sys
from common import L

U = lambda key, portion, q, en, es, lessons: {"key": key, "portion": portion, "questions": q, "title": L(en, es), "lessons": lessons}
l = lambda n, en, es, minutes=4: {"number": n, "title": L(en, es), "video": minutes}

units = [
  U("N1", "national", 11, "Real Property, Legal Descriptions and Land Use", "Propiedad inmueble, descripciones legales y uso del suelo", [
    l("N1.1", "Land, property rights and fixtures", "Terreno, derechos de propiedad y accesorios fijos"),
    l("N1.2", "What makes land valuable, and legal descriptions", "Qué da valor al terreno y las descripciones legales"),
    l("N1.3", "Land use controls: public and private", "Controles del uso del suelo: públicos y privados")]),
  U("N2", "national", 9, "Ownership, Transfer and Recording of Title", "Propiedad, transmisión y registro del título", [
    l("N2.1", "Estates in land: freehold and leasehold", "Derechos sobre la tierra: dominio y arrendamiento"),
    l("N2.2", "Ways to hold title, and encumbrances", "Formas de tener el título y gravámenes"),
    l("N2.3", "Deeds, recording and title insurance", "Escrituras, registro y seguro de título")]),
  U("N3", "national", 11, "Property Value and Appraisal", "Valor de la propiedad y tasación", [
    l("N3.1", "What value means, and the appraisal process", "Qué es el valor y el proceso de tasación"),
    l("N3.2", "Sales comparison and cost approaches", "Enfoques de comparación de ventas y de costo"),
    l("N3.3", "Income approach, CMAs and BPOs", "Enfoque de ingresos, CMA y BPO")]),
  U("N4", "national", 16, "Real Estate Contracts and Agency", "Contratos y representación en bienes raíces", [
    l("N4.1", "Contract basics: kinds, elements and status", "Bases de los contratos: tipos, elementos y estado"),
    l("N4.2", "Performance, breach, sales contracts and options", "Cumplimiento, incumplimiento, compraventa y opciones"),
    l("N4.3", "Agency: how it starts and ends", "Representación: cómo empieza y termina"),
    l("N4.4", "Duties to clients and customers", "Deberes con clientes y con terceros")]),
  U("N5", "national", 10, "Real Estate Practice", "Práctica inmobiliaria", [
    l("N5.1", "The broker's job and brokerage agreements", "El trabajo del bróker y los acuerdos de corretaje"),
    l("N5.2", "Fair housing", "Vivienda justa"),
    l("N5.3", "Property management, antitrust and risk", "Administración de propiedades, competencia y riesgos")]),
  U("N6", "national", 9, "Property Disclosures and Environmental Issues", "Divulgaciones y temas ambientales", [
    l("N6.1", "Environmental hazards and federal laws", "Riesgos ambientales y leyes federales"),
    l("N6.2", "Flood zones and disclosure duties", "Zonas inundables y deberes de divulgación")]),
  U("N7", "national", 7, "Financing and Settlement", "Financiamiento y cierre", [
    l("N7.1", "Notes, deeds of trust, loan types and lenders", "Pagarés, escrituras de fideicomiso, tipos de préstamo y prestamistas"),
    l("N7.2", "Federal lending laws and closing", "Leyes federales de préstamos y el cierre")]),
  U("N8", "national", 7, "Real Estate Math", "Matemáticas de bienes raíces", [
    l("N8.1", "The one method: Part ÷ Whole = Rate", "Un solo método: parte ÷ total = tasa"),
    l("N8.2", "Area and measurement", "Área y medidas"),
    l("N8.3", "Commissions and splits", "Comisiones y repartos"),
    l("N8.4", "Loans: LTV, points and interest", "Préstamos: LTV, puntos e intereses"),
    l("N8.5", "Prorations and closing costs", "Prorrateos y costos de cierre"),
    l("N8.6", "Value, investment and property management math", "Matemáticas de valor, inversión y administración")]),
  U("T1", "state", 3, "TREC: Duties and Powers", "TREC: funciones y facultades", [
    l("T1.1", "TREC, complaints and penalties", "TREC, quejas y sanciones")]),
  U("T2", "state", 3, "Licensing in Texas", "Licencias en Texas", [
    l("T2.1", "Who needs a license, and getting and keeping one", "Quién necesita licencia, y cómo obtenerla y conservarla")]),
  U("T3", "state", 9, "Standards of Conduct", "Normas de conducta", [
    l("T3.1", "TREC's Canons and grounds for discipline", "Los Cánones de TREC y las causas de sanción"),
    l("T3.2", "Unauthorized practice of law and trust accounts", "Ejercicio no autorizado del derecho y cuentas fiduciarias"),
    l("T3.3", "Fees, rebates and advertising", "Honorarios, reembolsos y publicidad")]),
  U("T4", "state", 11, "Agency and Brokerage in Texas", "Representación y corretaje en Texas", [
    l("T4.1", "The IABS and saying who you represent", "El IABS y decir a quién representa"),
    l("T4.2", "Written agreements before showing (SB 1968)", "Acuerdos por escrito antes de mostrar (SB 1968)"),
    l("T4.3", "Intermediary practice and appointments", "Intermediación y designaciones"),
    l("T4.4", "Duties to your client, and getting paid", "Deberes con su cliente y el cobro"),
    l("T4.5", "Brokers, supervisors and unlicensed assistants", "Brókers, supervisores y asistentes sin licencia")]),
  U("T5", "state", 9, "Texas Contracts and Forms", "Contratos y formularios de Texas", [
    l("T5.1", "TREC forms: which one, and when", "Formularios de TREC: cuál y cuándo"),
    l("T5.2", "Walking through the resale contract", "Recorrido por el contrato de reventa", 5),
    l("T5.3", "The statute of frauds in Texas", "La ley contra el fraude en Texas"),
    l("T5.4", "The Seller's Disclosure Notice", "El aviso de divulgación del vendedor")]),
  U("T6", "state", 5, "Texas Special Topics", "Temas especiales de Texas", [
    l("T6.1", "Community property, homestead, DTPA, wills and estates", "Bienes gananciales, homestead, DTPA, testamentos y sucesiones"),
    l("T6.2", "Landlord-tenant, foreclosure, liens, HOAs, VLB and equitable interest", "Arrendamiento, ejecución hipotecaria, gravámenes, HOA, VLB e interés equitativo")]),
]

# The 2-week plan: each night ~55–65 minutes: 3 lessons (about 10 min each: 4-min video, check-in, 4 questions,
# cards), a 10-minute math drill and 15 minutes of mixed review. Texas every night from night 1.
nights = [
  ["Diagnostic (50 questions, about 50 min)", "N8.1", "T4.1"],
  ["N4.1", "T4.2", "N8.2"],
  ["N4.2", "T4.3", "N8.3"],
  ["N4.3", "N4.4", "T4.4"],
  ["T5.1", "T5.2", "N8.4"],
  ["T5.3", "T5.4", "T4.5"],
  ["Weekly check-up (30 questions, 40 min)", "N1.1", "N1.2"],
  ["N1.3", "N2.1", "N8.5"],
  ["N2.2", "N2.3", "T3.1"],
  ["N3.1", "N3.2", "T3.2"],
  ["N3.3", "N5.1", "T3.3"],
  ["N5.2", "N5.3", "N8.6"],
  ["N6.1", "N6.2", "T6.1"],
  ["N7.1", "N7.2", "T6.2", "T1.1", "T2.1"],
]

plan = {"nights": nights, "simulation": "Day 15: full exam simulation (national 85 questions in 150 min + Texas 50 in 90 min)",
        "budget": {"nights_hours": 13.5, "simulation_hours": 4.0, "total_hours": 17.5}}

lessons = [x for u in units for x in u["lessons"]]
planned = [x for n in nights for x in n if x[:1] in "NT" and "." in x]
assert len(lessons) == 42, len(lessons)
assert sorted(planned) == sorted(x["number"] for x in lessons), set(x["number"] for x in lessons) ^ set(planned)
json.dump({"units": units, "plan": plan}, open(sys.argv[1], "w"), ensure_ascii=False, indent=1)
print(len(units), "units", len(lessons), "lessons", sum(x["video"] for x in lessons), "video minutes per language")
