# Journal de bord individuel (exemple rempli)

**Nom et prénom :** RANDRIANARIVELO Aina Nathanaël
**Numéro étudiant :** ETU4014
**Binôme avec :** ANDRIAMANANTENA Nia Itokiana (ETU3925)

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 11h25 | 1| Disponibilité(R2) | `932ca7402576b45ea980bc9f1b4aea69f1da888c` | Superposition de 2 dates|  |
| 2 | 18/12 11h50 | 2 | Remise(R8)| `efded7ec6a4002adc131a8b67c9b96e0cb82decf` | Remise à partir de 7 nuits |  |
| 3 | 18/12 12h17 | 2 | Remise de fidelite(R9)| `ca0c18ac18b10967da2bbf067eccacd6ca9426da` | Remise pour un client ayant deja 2 sejour terminés | |
| 4 | 18/12 12h20 | 2 | Remise non cumulable (R10)| `efded7ec6a4002adc131a8b67c9b96e0cb82decf` | Test sur un sejour de plus de 30 jours | Seul la remise sur la durée la plus longue est gardé |
| 5 | 18/12 12h36| 2 | Taxes de séjour(R11)| `b54d1f844e4043344af292648a3efd116d70cf21` | 2 adultes sur 3 nuits = 12 000 Ar, sur 7 nuits = 28 000 Ar, et 3 adultes sur 10 nuits = 42 000 Ar |  |
| 6 | 18/12 13h46| 2 | Accompte(R12)| `cdad90f7b3beb0cbbcd93d36fc7c106f9ab3f9b3` | arrivée à 7 jours (acompte arrondi à 341 000 Ar), à 6 jours (net entier), net inférieur au montant arrondi et net égal à zéro |  |
| 7 | 18/12 14h33| 3 | mettre la reservation dans une transatction(R15)| `73f7c73a100801af39e852241efd7fda7035784c` | Si le bungalow n’est plus libre, la transaction est annulée et rien n’est inséré. En cas d’erreur SQL, le rollback est également effectué |  |
## Relectures croisées

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `b73c0d8` | La requête compte deux fois les fermetures qui touchent une réservation | `7d8e3f4` |
| 2 | `3b5a8f1` | Le pourcentage de fidélité est écrit en dur à deux endroits | `f6e07c3` |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `2a6b9c0` |
| 2 | | |
| 3 | | |
