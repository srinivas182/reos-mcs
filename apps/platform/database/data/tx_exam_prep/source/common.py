"""Helpers shared by the unit files."""
import json

def L(en, es):
    return {"en": en, "es": es}

def S(heading, lines):
    return {"heading": heading, "lines": lines}

def Q(topic, correct, en, es, source):
    assert len(en[1]) == 4 and len(es[1]) == 4 and 0 <= correct < 4
    return {"topic": topic, "correct": correct, "source": source,
            "en": {"prompt": en[0], "options": en[1], "explanation": en[2]},
            "es": {"prompt": es[0], "options": es[1], "explanation": es[2]}}

def C(front, back):
    return {"front": front, "back": back}

def save(unit, path):
    for lesson in unit["lessons"]:
        lines = sum(len(s["lines"]) for s in lesson["sections"])
        for c in lesson["checkins"]:
            assert c["after_line"] < lines, (lesson["key"], c)
    json.dump(unit, open(path, "w"), ensure_ascii=False, indent=1)
    print(unit["key"], len(unit["lessons"]), "lessons,", sum(len(l["questions"]) for l in unit["lessons"]), "questions,",
          sum(len(l["flashcards"]) for l in unit["lessons"]), "cards")
