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
if [ ! -f "$CONFIG/server.env" ] && [ -z "$TEST" ]; then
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

step "System updates and programs"
export DEBIAN_FRONTEND=noninteractive NEEDRESTART_MODE=a
apt-get update -q
if [ -z "$TEST" ]; then
    apt-get upgrade -yq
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

    step "SSH: only with a key"
    if [ -s /root/.ssh/authorized_keys ]; then
        # The first value that sshd reads is the one that counts, so this file has to be the first.
        mkdir -p /etc/ssh/sshd_config.d
        printf 'PasswordAuthentication no\nKbdInteractiveAuthentication no\nPermitRootLogin prohibit-password\n' > /etc/ssh/sshd_config.d/00-stratcom.conf
        sshd -t || { rm /etc/ssh/sshd_config.d/00-stratcom.conf; fail "The SSH settings are not valid, so they were removed."; }
        systemctl reload ssh
        settings=$(sshd -T)
        grep -q '^passwordauthentication no' <<< "$settings" || fail "SSH still accepts passwords. Look at /etc/ssh/sshd_config."
        echo "Passwords are no longer accepted."
    else
        echo "WARNING: there is no key in /root/.ssh/authorized_keys, so passwords are still accepted."
        echo "Add a key and run this again."
    fi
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
mkdir -p "$CONFIG"
if [ ! -f "$CONFIG/server.env" ]; then
    printf 'SITE_DOMAIN=%s\nBRANCH=%s\nDB_PASSWORD=%s\nDB_ROOT_PASSWORD=%s\nCOMPOSE_PROFILES=\n' \
        "$DOMAIN" "$BRANCH" "$(openssl rand -hex 24)" "$(openssl rand -hex 24)" > "$CONFIG/server.env"
fi
umask 022
mkdir -p "$CONFIG/web"
[ -z "$TEST" ] || echo 'tls internal' > "$CONFIG/web/tls.caddy"
stratcom configure

step "Building the game. The first time takes several minutes"
stratcom up

cp "$HOME_DIR"/deploy/beta/stratcom-backup.{service,timer} /etc/systemd/system/
systemctl daemon-reload
systemctl enable --now stratcom-backup.timer

step "Installed"
stratcom status || true
