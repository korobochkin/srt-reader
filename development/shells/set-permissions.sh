#!/usr/bin/env bash

set -Eeuo pipefail

CONTAINER_UID=$1
CONTAINER_GID=$2

SUBUID_START=$(getsubids "${USER}" | awk '{print $3; exit}')
SUBGID_START=$(getsubids -g "${USER}" | awk '{print $3; exit}')

TARGET_UID=$((SUBUID_START + CONTAINER_UID - 1))
TARGET_GID=$((SUBGID_START + CONTAINER_GID - 1))

if [ ! -d vendor ]; then
  mkdir -p vendor
fi

sudo chmod \
  666 \
  composer.json composer.lock

sudo find \
  development grammar source tests vendor \
  -type f \
  -print0 \
  | \
  xargs -0 sudo chmod 666

sudo find \
  development grammar source tests vendor \
  -type d \
  -print0 \
  | \
  xargs -0 sudo chmod 777

sudo find \
  vendor/bin \
  -type f \
  -print0 \
  | \
  xargs -0 sudo chmod 777

sudo chown -R \
  "${TARGET_UID}:${TARGET_GID}" \
  development grammar source tests vendor composer.json composer.lock
