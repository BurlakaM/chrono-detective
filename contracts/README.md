# Контракти між сервісами

Приклади тіл повідомлень. Конверт: `messageId`, `type`, `cellId`, `caseId`, `payload` і необов'язковий `traceId` (32 hex): trace id запиту, з якого повідомлення виникло.

| Тип | Хто шле | Хто читає |
|---|---|---|
| `game.case_requested.v1` | game | world |
| `world.case_recorded.v1` | world | game |
| `world.witness_knowledge.v1` | world | witness |
| `game.intervention_requested.v1` | game | world |
| `world.branch_recorded.v1` | world | game |

Тести `world` перевіряють, що він породжує саме такі записи, а тести `game` і `witness` читають ті самі файли.
`world.witness_knowledge.v1` містить, що кожен свідок знає. Винного там немає: злочинець замість правди про момент злочину отримує легенду.
`world.branch_recorded.v1` описує альтернативну гілку: те саме, що й запис справи (лише спостереження), але без розгадки й без ознаки, чи стався злочин. Гравець бачить це лише з того, що спостережено.
Несумісна зміна формату означає нову версію типу.
