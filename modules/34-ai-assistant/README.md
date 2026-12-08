# Module 34 — Assistant IA (chatbot, génération du site, réponses aux avis)

**État : base de données prête · pages PHP à faire.**

## Base de données (`schema.sql`)

Tables créées : `ai_conversations`, `ai_messages`, `ai_generations`, `ai_usage_monthly`.

Modules requis avant celui-ci : aucun.

Installation seule (avec ses dépendances) :

```bash
php modules/tools/install.php 34-ai-assistant
```

## Prochaine étape : le PHP

Brancher le widget `templates/assistant-widget.php` sur un fournisseur d'IA (clé API dans le `.env`), quotas par plan, propositions de textes à valider.

Suivre la même organisation que les modules terminés (par exemple `14-reviews/`) : un fichier de fonctions métier, des pages qui commencent par `require_once __DIR__ . '/../_core/bootstrap.php';`, et un README.
