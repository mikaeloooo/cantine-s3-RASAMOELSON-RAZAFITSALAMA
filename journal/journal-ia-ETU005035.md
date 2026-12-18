# Journal IA : ETU<numéro>

> Copiez ce fichier dans `journal/` sous le nom `journal-ia-ETU<numéro>.md`.
> L'IA est autorisée **à condition d'être déclarée ici**. Un usage non déclaré est sanctionné par une note négative.
> Aucun usage d'IA ? Écrivez « Aucun usage d'IA » dans la section ci-dessous et gardez le fichier.

- **Nom et prénom** : RAZAFITSALAMA FITAHIANTSOA FABIEN
- **Numéro d'étudiant** : ETU005035

## Usages de l'IA

| N° | Date | Outil | Demande (résumé) | Réponse : gardée, modifiée ou rejetée (pourquoi) | Vérification faite | Hash du commit |
|---|---|---|---|---|---|---|
| 1 | 2026-12-18 | Claude | Aide pour structurer T2 (validation R1 et R2) | Modifiée : j'ai gardé la structure en deux fonctions. J'ai ajouté trim() sur le nombre de couverts, car " 20" était refusé alors qu'il est raisonnable de l'accepter. | php -l sans erreur. Testé dans le formulaire N1-01 à N1-14 : tous conformes au résultat attendu. N1-09 et N1-14 enregistrés dans la liste.|ada63c0 |
| 2 | 2026-12-18 | Claude | Code de la route `POST /reserver` (lecture du formulaire, appel de R1 et R2, enregistrement avec `montant = 0`, message de succès ou d'erreur) | Gardée pour la structure (lecture des champs, `$erreur ??=`, `INSERT` préparé, `Flight::render`). Modifiée : aucune modification | `php -l public/index.php` sans erreur. Testé dans le formulaire : N1-01 à N1-14. Refus : la liste ne change pas. Acceptés : N1-09 et N1-14 apparaissent avec statut `confirmee` et montant 0 Ar. | c5e1172 |
| 3 | 2026-12-18 | Claude | Code de la route `POST /annuler/@id` (R8 : remboursement selon l'écart avant le premier jour, statut `annulee`) | Gardée pour la structure. Modifiée : aucune modification | `php -l public/index.php` sans erreur. Testé N2-10 à N2-19 : résultats conformes à l'énoncé. |  |


## Bilan personnel

- Une réponse de l'IA que j'ai trouvée fausse ou incomplète, et comment je l'ai vu :
- Une partie de mon code que je sais expliquer sans l'aide de l'IA :