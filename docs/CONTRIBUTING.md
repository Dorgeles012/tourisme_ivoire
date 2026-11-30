# Contribution

1. Gardez les rôles `super_admin` et `user` uniquement; n’ajoutez pas de module quiz.
2. Toute nouvelle donnée touristique doit venir de l’API et de la base, jamais d’un tableau codé en dur.
3. Ajoutez une migration ascendante et réversible pour toute modification du schéma.
4. Appliquez la validation côté API et échappez les sorties HTML.
5. Protégez les routes d’écriture côté serveur avec le middleware `super_admin`.
6. Les catégories et paramètres visibles dans les interfaces sont chargés depuis l’API.
7. Décrivez les nouveaux endpoints dans `docs/API.md` et les changements notables dans `docs/CHANGELOG.md`.
