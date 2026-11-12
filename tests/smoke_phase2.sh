#!/usr/bin/env bash
# =====================================================================
#  Test "fumée" de la phase 2 : on lance le serveur PHP intégré et on
#  vérifie avec curl les comportements importants (codes HTTP, sécurité).
#  Usage : bash tests/smoke_phase2.sh      (base de données souk_sfax chargée)
# =====================================================================
set -u
cd "$(dirname "$0")/.."

PORT=8099
BASE="http://127.0.0.1:$PORT"
JAR=$(mktemp)
PASS=0; FAIL=0

php -S 127.0.0.1:$PORT -t public public/index.php >/tmp/souk-smoke-server.log 2>&1 &
SERVER=$!
trap 'kill $SERVER 2>/dev/null; rm -f "$JAR"' EXIT
sleep 1

check() { # check "description" attendu obtenu
    if [[ "$3" == "$2" ]]; then PASS=$((PASS+1)); echo "  ok   $1"; else FAIL=$((FAIL+1)); echo "  FAIL $1 (attendu: $2, obtenu: $3)"; fi
}
code()   { curl -s -o /dev/null -w '%{http_code}' -b "$JAR" -c "$JAR" "$@"; }
body()   { curl -s -b "$JAR" -c "$JAR" "$@"; }
header() { curl -s -o /dev/null -D - -b "$JAR" -c "$JAR" "$@"; }
token()  { body "$BASE$1" | grep -o 'name="csrf-token" content="[a-f0-9]*"' | grep -o '[a-f0-9]\{64\}'; }
sid()    { grep SOUKSESSID "$JAR" | awk '{print $7}'; }

echo "Pages publiques"
check "GET / → 200"                          200 "$(code "$BASE/")"
check "GET /connexion → 200"                 200 "$(code "$BASE/connexion")"
check "GET /inscription → 200"               200 "$(code "$BASE/inscription")"
check "page inconnue → 404"                  404 "$(code "$BASE/nexiste-pas")"
check "PUT / → 405"                          405 "$(code -X PUT "$BASE/")"
check "/api/nope → 404 en JSON"              '{"error":"Page introuvable."}' "$(body "$BASE/api/nope")"
check "les catégories du seed sont affichées" 1 "$(body "$BASE/" | grep -c 'Huiles &amp; épices')"

echo "Protection des pages"
check "/admin sans connexion → 302"          302 "$(code "$BASE/admin")"
check "  … vers /admin/connexion"            1 "$(header "$BASE/admin" | grep -ci '^location: /admin/connexion')"
check "/mes-commandes sans connexion → 302"  1 "$(header "$BASE/mes-commandes" | grep -ci '^location: /connexion?redirect=%2Fmes-commandes')"

echo "CSRF"
check "POST /connexion sans jeton → 419"     419 "$(code -X POST -d 'email=client@souksfax.tn&mot_de_passe=Client@2026' "$BASE/connexion")"
check "POST avec mauvais jeton → 419"        419 "$(code -X POST -d '_csrf=bad&email=x' "$BASE/connexion")"

echo "Connexion client"
T=$(token /connexion)
M1=$(body -X POST --data-urlencode "_csrf=$T" -d 'email=client@souksfax.tn&mot_de_passe=mauvais' "$BASE/connexion" | grep -o 'E-mail ou mot de passe incorrect')
M2=$(body -X POST --data-urlencode "_csrf=$T" -d 'email=inconnu@souksfax.tn&mot_de_passe=Client@2026' "$BASE/connexion" | grep -o 'E-mail ou mot de passe incorrect')
check "mauvais mot de passe → message générique" "E-mail ou mot de passe incorrect" "$M1"
check "e-mail inconnu → même message"           "$M1" "$M2"
BEFORE=$(sid)
check "bonne connexion → 302"                302 "$(code -X POST --data-urlencode "_csrf=$T" -d 'email=client@souksfax.tn&mot_de_passe=Client@2026&redirect=/mes-commandes' "$BASE/connexion")"
AFTER=$(sid)
check "l'identifiant de session a changé"    1 "$([[ "$BEFORE" != "$AFTER" && -n "$AFTER" ]] && echo 1 || echo 0)"
check "/mes-commandes connecté → 200"         200 "$(code "$BASE/mes-commandes")"
check "le prénom est affiché"                1 "$(body "$BASE/" | grep -c 'Bonjour Amira')"
check "client ≠ admin : /admin reste fermé"  302 "$(code "$BASE/admin")"
T=$(token /)
check "déconnexion → 302"                    302 "$(code -X POST --data-urlencode "_csrf=$T" "$BASE/deconnexion")"
check "/mes-commandes après déconnexion → 302" 302 "$(code "$BASE/mes-commandes")"

echo "Redirection externe refusée"
T=$(token /connexion)
check "redirect=//evil.com → retour à /"     1 "$(header -X POST --data-urlencode "_csrf=$T" -d 'email=client@souksfax.tn&mot_de_passe=Client@2026&redirect=//evil.com' "$BASE/connexion" | tr -d '\r' | grep -ci '^location: /$')"
T=$(token /); code -X POST --data-urlencode "_csrf=$T" "$BASE/deconnexion" >/dev/null

echo "Inscription"
T=$(token /inscription)
REG="nom=Test&prenom=Rania&telephone=%2B216%2055%20111%20222&adresse=3%20rue%20X&ville=Sfax&mot_de_passe=Secret123&confirmation=Secret123"
check "e-mail déjà utilisé (casse différente)" 1 "$(body -X POST --data-urlencode "_csrf=$T" -d "$REG&email=Client@SoukSfax.tn" "$BASE/inscription" | grep -c 'Cet e-mail est déjà utilisé')"
check "le mot de passe n'est pas renvoyé"    0 "$(body -X POST --data-urlencode "_csrf=$T" -d "$REG&email=Client@SoukSfax.tn" "$BASE/inscription" | grep -c 'Secret123')"
check "XSS : le nom saisi est échappé"       1 "$(body -X POST --data-urlencode "_csrf=$T" -d 'nom=%3Cscript%3Ealert(1)%3C%2Fscript%3E' "$BASE/inscription" | grep -c '&lt;script&gt;alert(1)&lt;/script&gt;')"
NEW="rania.$RANDOM@example.tn"
check "inscription valide → 302"             302 "$(code -X POST --data-urlencode "_csrf=$T" -d "$REG&email=$NEW" "$BASE/inscription")"
check "nouveau client connecté"              1 "$(body "$BASE/" | grep -c 'Bonjour Rania')"
T=$(token /); code -X POST --data-urlencode "_csrf=$T" "$BASE/deconnexion" >/dev/null

echo "Connexion administrateur"
T=$(token /admin/connexion)
check "mauvais mot de passe admin → 422"     422 "$(code -X POST --data-urlencode "_csrf=$T" -d 'email=admin@souksfax.tn&mot_de_passe=x' "$BASE/admin/connexion")"
check "bonne connexion admin → 302"          302 "$(code -X POST --data-urlencode "_csrf=$T" -d 'email=admin@souksfax.tn&mot_de_passe=Admin@2026' "$BASE/admin/connexion")"
check "tableau de bord → 200"                200 "$(code "$BASE/admin")"
check "2 commandes en attente affichées"     1 "$(body "$BASE/admin" | tr -d '\n ' | grep -c 'stat-card__value">2</div><divclass="stat-card__label">Commandesenattente')"
check "admin ≠ client : /mes-commandes fermé" 302 "$(code "$BASE/mes-commandes")"
T=$(token /admin)
check "déconnexion admin → 302"              302 "$(code -X POST --data-urlencode "_csrf=$T" "$BASE/admin/deconnexion")"
check "/admin après déconnexion → 302"       302 "$(code "$BASE/admin")"

echo "Fichiers statiques"
check "CSS servi"                            200 "$(code "$BASE/assets/css/app.css")"
check "Bootstrap local servi"                200 "$(code "$BASE/assets/vendor/bootstrap/bootstrap.min.css")"

echo
echo "Résultat : $PASS ok, $FAIL échec(s)"
[[ $FAIL -eq 0 ]]
