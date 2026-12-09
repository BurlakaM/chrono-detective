# Контракти між сервісами

Приклади тіл повідомлень. Конверт: `messageId`, `type`, `cellId`, `caseId`, `payload`.

| Тип | Хто шле | Хто читає |
|---|---|---|
| `game.case_requested.v1` | game | world |
| `world.case_recorded.v1` | world | game |
| `world.witness_knowledge.v1` | world | witness |

Тести `world` перевіряють, що він породжує саме такі записи, а тести `game` і `witness` читають ті самі файли.
`world.witness_knowledge.v1` містить, що кожен свідок знає. Винного там немає: злочинець замість правди про момент злочину отримує легенду.
Несумісна зміна формату означає нову версію типу.
