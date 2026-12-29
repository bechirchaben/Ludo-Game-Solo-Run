#!/bin/sh
# Tests de compilation de nyx-sass (nyx-sass.md § 9) : il n'existe pas de bibliothèque de
# test SASS autorisée, on compile donc de petits fichiers et on lit la sortie.
# À lancer dans le conteneur sass, depuis la racine du dépôt :
#   docker compose run --rm --entrypoint sh sass frameworks/nyx-sass/tests/run-tests.sh [filtre]
#
# Directives lues dans chaque cas (tests/cases/*.scss) :
#   // attendu: <texte>    doit figurer dans le CSS produit (style « expanded »)
#   // absent: <texte>     ne doit pas y figurer
#   // une-fois: <texte>   doit y figurer exactement une fois
#   // erreur: <texte>     la compilation doit échouer avec ce message
# Un cas qui compile ne doit produire aucun avertissement.
set -u

DIR=$(dirname "$0")
FILTER=${1:-}
OUT=$(mktemp)
ERR=$(mktemp)
LINES=$(mktemp)
passed=0
failed=0

report() { # $1 = libellé, $2 = problèmes (vide si réussi)
  if [ -z "$2" ]; then
    passed=$((passed + 1))
    echo "  RÉUSSI · $1"
  else
    failed=$((failed + 1))
    echo "  ÉCHEC  · $1 :$2"
  fi
}

compile() { # $1 = fichier ; sortie dans $OUT et $ERR, renvoie le code de sass
  sass --no-source-map --style=expanded --fatal-deprecation=1.80.0 "$1" >"$OUT" 2>"$ERR"
}

echo "Cas de compilation"
for file in "$DIR"/cases/*.scss; do
  name=$(basename "$file" .scss)
  case "$name" in *"$FILTER"*) ;; *) continue ;; esac
  problems=""
  compile "$file"
  status=$?
  expected_error=$(sed -n 's|^// erreur: ||p' "$file")
  if [ -n "$expected_error" ]; then
    [ "$status" -ne 0 ] || problems="$problems compilation réussie alors qu'une erreur était attendue ;"
    grep -qF -- "$expected_error" "$ERR" || problems="$problems message « $expected_error » absent ;"
  else
    [ "$status" -eq 0 ] || problems="$problems compilation en échec : $(head -n 2 "$ERR" | tr '\n' ' ') ;"
    [ ! -s "$ERR" ] || problems="$problems avertissement : $(head -n 2 "$ERR" | tr '\n' ' ') ;"
    sed -n 's|^// attendu: ||p' "$file" >"$LINES"
    while IFS= read -r line; do
      grep -qF -- "$line" "$OUT" || problems="$problems « $line » absent ;"
    done <"$LINES"
    sed -n 's|^// absent: ||p' "$file" >"$LINES"
    while IFS= read -r line; do
      ! grep -qF -- "$line" "$OUT" || problems="$problems « $line » présent ;"
    done <"$LINES"
    sed -n 's|^// une-fois: ||p' "$file" >"$LINES"
    while IFS= read -r line; do
      count=$(grep -cF -- "$line" "$OUT")
      [ "$count" -eq 1 ] || problems="$problems « $line » présent $count fois ;"
    done <"$LINES"
  fi
  report "$name" "$problems"
done

if [ -z "$FILTER" ]; then
  echo "Contrôles de la feuille complète"
  SRC="$DIR/../src"
  compile "$SRC/nyx.scss"
  status=$?
  problems=""
  [ "$status" -eq 0 ] || problems=" compilation en échec : $(head -n 2 "$ERR" | tr '\n' ' ')"
  [ ! -s "$ERR" ] || problems="$problems avertissement : $(head -n 2 "$ERR" | tr '\n' ' ')"
  report "nyx.scss compile sans avertissement" "$problems"
  # Feuille complète gardée pour la page de test du navigateur (tests/browser/themes.html).
  if [ "$status" -eq 0 ]; then
    mkdir -p "$DIR/../dist" && cp "$OUT" "$DIR/../dist/nyx.css"
  fi

  px=$(grep -cE '[0-9.]+px' "$OUT")
  report "aucune valeur px dans le CSS produit" "$([ "$px" -eq 0 ] || echo " $px ligne(s)")"
  px=$(grep -rnE '[0-9.]+px' "$SRC" | head -n 3)
  report "aucune valeur px dans les sources" "$([ -z "$px" ] || echo " $px")"

  # Motif écrit avec des classes de caractères pour ne pas se trouver lui-même (ni le grep global).
  words=$(grep -rniE 'p[a]wn|b[o]ard|c[a]rd|pl[a]yer|g[a]me|d[i]ce|l[u]do' "$DIR/.." | head -n 3)
  report "règle d'or : aucun mot du jeu" "$([ -z "$words" ] || echo " $words")"

  functions=$(grep -cE '^@function [a-z]' "$SRC/tools/_functions.scss")
  mixins=$(grep -cE '^@mixin [a-z]' "$SRC/tools/_mixins.scss")
  report "au moins 3 fonctions ($functions) et 5 mixins ($mixins) publics" \
    "$([ "$functions" -ge 3 ] && [ "$mixins" -ge 5 ] || echo " trop peu")"

  # Couche components (S2-10) : au moins 12 blocs, un fichier par bloc, et des classes seulement
  # (ni balise, ni identifiant : la spécificité reste constante, nyx-sass.md § 3.1).
  blocks=0
  problems=""
  for file in "$SRC"/components/_*.scss; do
    name=$(basename "$file" .scss | sed 's/^_//')
    [ "$name" = index ] && continue
    blocks=$((blocks + 1))
    grep -qE "^\\.nyx-$name( \\{|,)" "$OUT" || problems="$problems .nyx-$name absent ;"
  done
  report "au moins 12 composants ($blocks), chacun avec son bloc" \
    "$([ "$blocks" -ge 12 ] || echo " trop peu ;")$problems"
  compile "$SRC/components/_index.scss"
  bare=$(grep -E '(\{|,)$' "$OUT" | grep -vE '^ *(\.|@|from|to|[0-9]+%|--|[a-z-]+:)' | head -n 3)
  report "composants : sélecteurs de classe uniquement" "$([ -s "$OUT" ] || echo " rien de compilé")$([ -z "$bare" ] || echo " $bare")"

  important=$(grep -rln '!important' "$SRC" | grep -vE 'utilities/|generic/_motion|generic/_reset|tools/_mixins' | head -n 3)
  report "!important seulement dans utilities (et les exceptions documentées)" "$([ -z "$important" ] || echo " $important")"
fi

rm -f "$OUT" "$ERR" "$LINES"
echo
echo "$passed réussi(s), $failed échec(s)."
[ "$failed" -eq 0 ]
