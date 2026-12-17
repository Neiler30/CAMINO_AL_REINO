# Question Files

This folder stores one JSON file per Bible book (30 levels per book, 10 questions per level).

## Folder Structure

- `antiguo/` -> Old Testament books
- `nuevo/` -> New Testament books

`get_level_questions.php` first looks inside the testament folder and then falls back to the root `questions/` folder for backward compatibility.

## JSON format (recommended)

```json
{
  "book": "genesis",
  "testament": "antiguo",
  "levels": {
    "1": {
      "topic": "Tema del nivel",
      "questions": [
        {
          "referencia": "GEN-1-01",
          "pregunta": "Texto de la pregunta",
          "opciones": ["A", "B", "C", "D"],
          "respuesta_correcta": "A",
          "justificacion": "Explicacion breve"
        }
      ]
    }
  }
}
```

## Notes

- Keys inside `levels` should be strings from `"1"` to `"30"`.
- `respuesta_correcta` should match one of the `opciones`.
- Backward-compatible format is also accepted:
  - `{ "1": [...], "2": [...] }`
