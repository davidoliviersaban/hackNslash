#!/usr/bin/env bash
set -euo pipefail

base="${1:-master}"
root="$(git rev-parse --path-format=absolute --git-common-dir)/.."
cd "$root"

candidates=()
while IFS= read -r line; do
  case "$line" in
    "worktree "*) path="${line#worktree }" ;;
    "branch "*) branch="${line#branch refs/heads/}" ;;
    "")
      if [ "$path" != "$(pwd -P)" ] && [ -n "${branch:-}" ]; then
        if [ -n "$(git -C "$path" status --porcelain | grep -vx '?? bga-hacknslash/vendor')" ]; then
          echo "skip  $branch: uncommitted changes"
        elif ! git merge-base --is-ancestor "$branch" "$base"; then
          echo "skip  $branch: $(git rev-list --count "$base..$branch") commit(s) not in $base"
        else
          candidates+=("$path|$branch")
        fi
      fi
      path="" branch=""
      ;;
  esac
done < <(git worktree list --porcelain; echo)

[ ${#candidates[@]} -eq 0 ] && { echo "nothing to clean"; exit 0; }

for entry in "${candidates[@]}"; do
  path="${entry%%|*}" branch="${entry#*|}"
  printf 'clean %s (%s, %s)? [y/N] ' "$branch" "${path#"$(pwd -P)/"}" "$(git log -1 --format='%h %ar' "$branch")"
  read -r answer < /dev/tty
  if [ "$answer" = "y" ]; then
    git worktree remove --force "$path"
    git branch -d "$branch"
  fi
done
