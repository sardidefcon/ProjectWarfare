#!/bin/bash
# Prepares an empty Ubuntu server for the beta. It can be run again: it keeps the passwords and the data.
#
#   bash install.sh playstratcom.com [branch]
set -euo pipefail

DOMAIN=${1:?Usage: install.sh domain [branch]}
BRANCH=${2:-main}
REPOSITORY=${STRATCOM_REPOSITORY:-https://github.com/sardidefcon/ProjectWarfare.git}
# Set by the automatic test: a certificate of its own, and neither the firewall nor SSH are touched.
TEST=${STRATCOM_TEST:-}
HOME_DIR=/opt/stratcom
CONFIG=/etc/stratcom

step() { printf '\n== %s\n' "$*"; }
fail() { printf '\nSTOPPED: %s\n' "$*" >&2; exit 1; }

[ "$(id -u)" = 0 ] || fail "It has to be run as root."
[[ $DOMAIN =~ ^[a-z0-9.-]+\.[a-z]+$ ]] || fail "That is not a domain: $DOMAIN"
# shellcheck source=/dev/null
. /etc/os-release
{ [ "$ID" = ubuntu ] && dpkg --compare-versions "$VERSION_ID" ge 22.04; } || fail "Ubuntu 22.04 or later is needed. This is ${PRETTY_NAME}."

# ---- Nothing else may live here ----
if [ ! -d "$CONFIG" ] && [ -z "$TEST" ]; then
    step "Checking that the server is empty"
    found=""
    listening=$(ss -Hltnp | awk '$4 !~ /^(127\.|\[::1\])/ && $4 !~ /:22$/ {print "  port " $4 " " $6}')
    [ -z "$listening" ] || found+=$'\n'"Programs that can be reached from outside:"$'\n'"$listening"
    installed=$(dpkg-query -W -f '${db:Status-Abbrev} ${Package}\n' nginx apache2 caddy mysql-server mariadb-server postgresql docker.io docker-ce plesk-core cpanel 2>/dev/null | awk '$1 ~ /^ii/ {print "  " $2}' || true)
    [ -z "$installed" ] || found+=$'\n'"Installed programs:"$'\n'"$installed"
    files=$({ find /opt /srv /var/www -mindepth 1 -maxdepth 1; find /home -mindepth 2 -maxdepth 2 ! -name '.*'; find /root -mindepth 1 -maxdepth 1 ! -name '.*' ! -name snap ! -name install.sh; } 2>/dev/null | sed 's/^/  /' || true)
    [ -z "$files" ] || found+=$'\n'"Files:"$'\n'"$files"
    [ -z "$found" ] || fail "This server is not empty. Nothing has been changed.$found"
    echo "It is empty."
fi
# From here on it is ours, so that the installation can go on if it is interrupted.
mkdir -p "$CONFIG"

step "System updates and programs"
export DEBIAN_FRONTEND=noninteractive NEEDRESTART_MODE=a
# A new server may be installing its own updates at this moment.
echo 'DPkg::Lock::Timeout "600";' > /etc/apt/apt.conf.d/90stratcom
apt-get update -q
if [ -z "$TEST" ]; then
    # The files of settings stay as they are, instead of asking.
    apt-get upgrade -yq -o Dpkg::Options::=--force-confdef -o Dpkg::Options::=--force-confold
    apt-get install -yq docker.io docker-compose-v2 docker-buildx
fi
apt-get install -yq ca-certificates curl git openssl rclone ufw fail2ban unattended-upgrades

if [ -z "$TEST" ]; then
    printf 'APT::Periodic::Update-Package-Lists "1";\nAPT::Periodic::Unattended-Upgrade "1";\n' > /etc/apt/apt.conf.d/20auto-upgrades

    if [ -z "$(swapon --noheadings --show)" ]; then
        step "2 GB of swap, in case the memory runs out"
        fallocate -l 2G /swapfile
        chmod 600 /swapfile
        mkswap /swapfile
        swapon /swapfile
        grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
    fi

    step "Firewall: only SSH and the website"
    ufw allow 22/tcp
    ufw allow 80/tcp
    ufw allow 443/tcp
    ufw --force enable
    systemctl enable --now fail2ban docker
fi

step "The game"
if [ -d "$HOME_DIR/.git" ]; then
    git -C "$HOME_DIR" fetch origin "$BRANCH"
    git -C "$HOME_DIR" checkout -B "$BRANCH" FETCH_HEAD
else
    git clone --branch "$BRANCH" "$REPOSITORY" "$HOME_DIR"
fi
ln -sf "$HOME_DIR/deploy/beta/stratcom" /usr/local/bin/stratcom

step "Passwords and settings"
umask 077
if [ ! -f "$CONFIG/server.env" ]; then
    printf 'SITE_DOMAIN=%s\nBRANCH=%s\nDB_PASSWORD=%s\nDB_ROOT_PASSWORD=%s\nCOMPOSE_PROFILES=\n' \
        "$DOMAIN" "$BRANCH" "$(openssl rand -hex 24)" "$(openssl rand -hex 24)" > "$CONFIG/server.env"
fi
umask 022
# Some test machines have a program of their own in 127.0.0.2:443.
[ -z "$TEST" ] || grep -q '^BIND_ADDRESS=' "$CONFIG/server.env" || echo 'BIND_ADDRESS=127.0.0.1' >> "$CONFIG/server.env"
sed -i "s|^BRANCH=.*|BRANCH=$BRANCH|" "$CONFIG/server.env"
mkdir -p "$CONFIG/web"
[ -z "$TEST" ] || echo 'tls internal' > "$CONFIG/web/tls.caddy"
stratcom configure

step "Building the game. The first time takes several minutes"
stratcom up

cp "$HOME_DIR"/deploy/beta/stratcom-backup.{service,timer} /etc/systemd/system/
systemctl daemon-reload
systemctl enable --now stratcom-backup.timer

step "Installed"
# The website needs a moment for its certificate.
for _ in $(seq 18); do
    [ -z "$TEST" ] || break
    curl -sf -o /dev/null -m 10 "https://$DOMAIN/up" && break
    sleep 5
done
stratcom status || true
echo
echo "To enter the website while it is closed: user stratcom, password $(cat "$CONFIG/gate-password")"
[ -n "$TEST" ] || [ -f /etc/ssh/sshd_config.d/00-stratcom.conf ] || echo "SSH still accepts passwords. After adding a key: stratcom lock-ssh"
