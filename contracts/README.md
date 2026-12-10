# Contracts between services

Examples of message bodies. Envelope: `messageId`, `type`, `cellId`, `caseId`, `payload` and an optional `traceId` (32 hex): the trace id of the request the message came from.

| Type | Sender | Reader |
|---|---|---|
| `game.case_requested.v1` | game | world |
| `world.case_recorded.v1` | world | game |
| `world.witness_knowledge.v1` | world | witness |
| `game.intervention_requested.v1` | game | world |
| `world.branch_recorded.v1` | world | game |

The `world` tests check that it produces exactly these records, and the `game` and `witness` tests read the same files.
`world.witness_knowledge.v1` holds what each witness knows. It does not name the culprit: instead of the truth about the moment of the crime the culprit gets an alibi.
`world.branch_recorded.v1` describes an alternative branch: the same as a case record (observations only), but without the solution and without a flag saying whether the crime happened. The player learns that only from what was observed.
An incompatible format change means a new version of the type.
