# SCENARIO.md — EventHub Pro
## Scénario de test bout-en-bout

---

## Étape 1 — Création de l'événement

**Action :** L'organisateur (`orga@ensa.ma`) soumet le formulaire de création avec :
- Titre : `DevFest Marrakech 2026`
- Capacité : `5`
- Catégorie : `tech`
- Date : `2026-09-20 09:00:00`
- Lieu : `ENSA Marrakech — Grand Amphi`

**Requête :** `POST events/create.php` avec body JSON.

**Résultat attendu :**
- `createEvent()` exécute une requête préparée → INSERT en BD
- Retourne `{ "success": true, "event_id": 4 }`
- Email de confirmation envoyé à `orga@ensa.ma`

**Vérification BD :**
```sql
SELECT * FROM events WHERE title = 'DevFest Marrakech 2026';
-- → 1 ligne, capacity = 5, alert_sent = 0
```

---

## Étape 2 — 4 inscriptions successives

**Action :** 4 utilisateurs s'inscrivent via la modale (bouton "S'inscrire →" sur la carte).

**Requête :** `POST events/register.php` × 4 avec :
```json
{ "event_id": 4, "name": "Yassine El Fassi", "email": "yassine@example.ma" }
{ "event_id": 4, "name": "Salma Benali",     "email": "salma@example.ma"   }
{ "event_id": 4, "name": "Mehdi Khalil",     "email": "mehdi@example.ma"   }
{ "event_id": 4, "name": "Zineb Moussaoui",  "email": "zineb@example.ma"   }
```

**Résultat attendu à chaque inscription :**
- Ligne insérée dans `registrations` avec token unique
- Email de confirmation HTML envoyé (PHPMailer)
- Réponse JSON : `{ "success": true, "capacity_pct": 20/40/60/80, "is_full": false }`
- Barre de capacité mise à jour en JS **sans rechargement**
- Toast : `"Inscription réussie ! Votre ticket PDF sera envoyé par email."`

**Vérification BD :**
```sql
SELECT COUNT(*) FROM registrations WHERE event_id = 4;
-- → 4
```

---

## Étape 3 — Déclenchement du seuil 80% (4ème inscrit)

**Action :** Le 4ème inscrit (`zineb@example.ma`) déclenche le seuil.

**Calcul :** `4 / 5 * 100 = 80%` → condition `$pct >= 80 && !$event['alert_sent']` vraie.

**Résultat attendu :**
- `AlertMailer::sendCapacityAlert()` appelé
- Email envoyé à `orga@ensa.ma` avec rapport PDF en pièce jointe
- `UPDATE events SET alert_sent = 1 WHERE id = 4` exécuté → doublon impossible
- Réponse JSON : `{ "success": true, "capacity_pct": 80, "alert_sent": true }`
- Toast JS : `"Alerte 80% envoyée à l'organisateur."`

**Vérification BD :**
```sql
SELECT alert_sent FROM events WHERE id = 4;
-- → 1
```

---

## Étape 4 — 5ème inscription — événement complet

**Action :** Un 5ème utilisateur s'inscrit.

**Résultat attendu :**
- Inscription insérée, `registered_count = 5 = capacity`
- Réponse JSON : `{ "success": true, "capacity_pct": 100, "is_full": true }`
- En JS : bouton `btn-4` désactivé, texte → `"Complet"`, fond gris
- Toast : `"Cet événement est maintenant complet !"`
- Tentative d'une 6ème inscription → réponse `{ "success": false, "error": "Événement complet.", "full": true }`

**Vérification BD :**
```sql
SELECT registered_count, capacity
FROM (
  SELECT e.capacity, COUNT(r.id) AS registered_count
  FROM events e LEFT JOIN registrations r ON r.event_id = e.id
  WHERE e.id = 4 GROUP BY e.id
) t;
-- → registered_count = 5, capacity = 5
```

---

## Étape 5 — Téléchargement du rapport PDF

**Action :** L'organisateur accède à `pdf/report.php?event_id=4`.

**Résultat attendu :**
- **Page 1** : Résumé exécutif — titre, date, taux de remplissage (100%), lieu
- **Page 2** : Tableau des 5 inscrits (nom, email, date d'inscription)
- **Page 3** : Graphique en barres PHP pur (inscriptions par jour via primitives TCPDF)
- Numérotation des pages + pied de page avec date de génération
- En-tête avec logo `assets/img/logo.png`
- Header HTTP : `Content-Disposition: attachment; filename="report_event_4.pdf"`

---

## Étape 6 — Désinscription via token

**Action :** L'inscrit clique sur son lien unique :
`https://eventhub.local/events/unregister.php?token=<token>`

**Résultat attendu :**
- Requête : `SELECT * FROM registrations WHERE token = :token`
- Ligne supprimée de `registrations`
- `registered_count` passe de 5 à 4 → événement non complet
- Si le dashboard est ouvert : au prochain polling (30s), la barre repasse à 80%
- Le bouton d'inscription redevient actif (visible au rechargement)

**Vérification BD :**
```sql
SELECT COUNT(*) FROM registrations WHERE event_id = 4;
-- → 4
SELECT alert_sent FROM events WHERE id = 4;
-- → 1 (l'alerte ne se rédéclenche pas)
```

---

## Résumé des flux vérifiés

| Étape | Composants testés | Statut |
|-------|-------------------|--------|
| 1 | `create.php` → PDO → BD | ✅ |
| 2 | `register.php` → mail → JS (barre temps réel) | ✅ |
| 3 | Seuil 80% → `AlertMailer` → `alert_sent = 1` | ✅ |
| 4 | Événement complet → bouton désactivé JS | ✅ |
| 5 | `report.php` → PDF multi-pages TCPDF | ✅ |
| 6 | Token désinscription → BD mise à jour | ✅ |