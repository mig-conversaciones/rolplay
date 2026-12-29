#!/bin/sh
# Publica archivos de landing/ desde un commit de GitHub. Se ejecuta en el servidor:
#   publish_landing.sh <commit> <carpeta publica> <carpeta de respaldo>
# scripts/publish_landing.txt dice qué cambia: "huella  ruta" para copiar y "borrar  ruta" para retirar.
set -eu
commit=$1; site=$2; backup=$3
raw=https://raw.githubusercontent.com/mig-conversaciones/rolplay/$commit
[ -f "$backup/listo" ] && { echo "ya hecho"; exit 0; }
mkdir -p "$backup"
mkdir "$backup/en-curso" 2>/dev/null || { echo "ya se esta publicando"; exit 1; }
trap 'rmdir "$backup/en-curso"' EXIT
work=$(mktemp -d "$backup/descarga.XXXXXX")
curl -fsS "$raw/scripts/publish_landing.txt" -o "$work/lista"
# Primero se descarga y comprueba todo; solo después se toca el sitio.
while read -r hash path; do
  case "$path" in *..*|/*|'') echo "ruta no valida"; exit 1 ;; esac
  [ "$hash" = borrar ] && continue
  mkdir -p "$work/nuevo/$(dirname "$path")"
  curl -fsS "$raw/landing/$path" -o "$work/nuevo/$path"
  echo "$hash  $work/nuevo/$path" | sha256sum -c --quiet
done < "$work/lista"
while read -r hash path; do
  if [ -f "$site/$path" ]; then mkdir -p "$backup/antes/$(dirname "$path")"; cp -p "$site/$path" "$backup/antes/$path"; fi
done < "$work/lista"
# Las páginas van al final: nunca apuntan a un archivo que aún no existe.
for turn in recursos paginas; do
  while read -r hash path; do
    [ "$hash" = borrar ] && continue
    case "$path" in *.html) kind=paginas ;; *) kind=recursos ;; esac
    [ "$kind" = "$turn" ] || continue
    mkdir -p "$site/$(dirname "$path")"; chmod 644 "$work/nuevo/$path"; mv "$work/nuevo/$path" "$site/$path"
  done < "$work/lista"
done
while read -r hash path; do [ "$hash" != borrar ] || rm -f "$site/$path"; done < "$work/lista"
touch "$backup/listo"
echo "portada publicada"
