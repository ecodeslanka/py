#!/usr/bin/env bash
# End-to-end test: a sample site, the installer, dashboard, API and scanner over real HTTP.
# Needs an EMPTY test database: DB_NAME=.. DB_USER=.. DB_PASS=.. [DB_HOST=..] bash tests/http.sh
set -u
: "${DB_NAME:?}" "${DB_USER:?}"
src=$(cd "$(dirname "$0")/.." && pwd); W=$(mktemp -d); S=$W/site; mkdir -p "$S/uploads"
cp -r "$src" "$S/security-agent"; rm -f "$S/security-agent/config.php"
cat > "$S/security-agent/config.php" <<P
<?php return ['db_host'=>'${DB_HOST:-127.0.0.1}','db_name'=>'$DB_NAME','db_user'=>'$DB_USER','db_pass'=>'${DB_PASS:-}',
'setup_key'=>'test-setup-key-123','secret'=>str_repeat('s',32),'api_token'=>str_repeat('t',32),'trusted_proxies'=>['127.0.0.1'],
'exclude_paths'=>['/editor/'],'rate_limit'=>[60,3600],'login_limit'=>[3,3600],'mode'=>is_file('$W/monitor')?'monitor':'block'];
P
cat > "$S/index.php" <<'P'
<?php require_once __DIR__ . '/security-agent/agent.php';
if (isset($_GET['form'])) { echo sa_form_fields(); exit; }
if (isset($_POST['contact'])) { echo sa_is_spam() ? 'SPAM' : 'SENT'; exit; }
if (isset($_POST['badpw'])) { sa_login_failed(); }
echo 'SITE OK';
P
B=http://127.0.0.1:8099; A=$B/security-agent
PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8099 -t "$S" >>"$W/log" 2>&1 & pid=$!
trap 'kill $pid; rm -rf "$W"' EXIT
sleep 1; n=0; bad=0
ok() { n=$((n+1)); if [[ "$3" != *"$2"* ]]; then bad=$((bad+1)); echo "FAIL $1: wanted '$2' got '${3:0:200}'"; fi; }
get() { local ip=$1; shift; curl -s -o "$W/body" -w '%{http_code}' -H "X-Forwarded-For: $ip" "$@"; }
sql() { DBQ="$1" php -r 'require "'"$S"'/security-agent/src/bootstrap.php"; $d=new SecurityAgent\Db(SecurityAgent\load_config()); echo $d->value(getenv("DBQ"));'; }

ok "site works before install (fail open)" "SITE OK" "$(curl -s $B/)"
ok "wrong setup key" "Wrong setup key" "$(curl -s $A/install.php -d 'key=x&user=admin&pass=correct-horse-1')"
ok "install" "admin/index.php" "$(curl -s $A/install.php -d 'key=test-setup-key-123&user=admin&pass=correct-horse-1')"
ok "second install refused" "Already installed" "$(curl -s $A/install.php -d 'key=test-setup-key-123&user=evil&pass=correct-horse-1')"

: > "$W/log"

ok "normal page" 200 "$(get 8.1.1.1 "$B/?q=hello+world")"
ok "normal post" 200 "$(get 8.1.1.1 $B/ -d "name=O'Brien&msg=Hello there")"
ok "sql injection" 403 "$(get 8.1.1.2 "$B/?id=1%27%20OR%20%271%27=%271")"
ok "xss in JSON" 403 "$(get 8.1.1.3 $B/ -H 'Content-Type: application/json' -d '{"a":{"b":"<script>x</script>"}}')"
ok "attack in cookie" 403 "$(get 8.1.1.4 $B/ -b 'x=../../../etc/passwd')"
ok "scanner" 403 "$(get 8.1.1.5 $B/ -A 'sqlmap/1.7')"
ok "probe" 403 "$(get 8.1.1.5 $B/index.php/.env)"
ok "exclusion needs the full path prefix" 403 "$(get 8.1.1.6 $B/index.php/editor/ -d 'c=<script>x</script>')"
sed -i "s#'/editor/'#'/index.php/editor/'#" "$S/security-agent/config.php"; sleep 3
ok "excluded path with full prefix" 200 "$(get 8.1.1.7 $B/index.php/editor/ -d 'c=<script>x</script>')"
ok "exclusion cannot be escaped" 403 "$(get 8.1.1.7 --path-as-is $B/index.php/editor/../x -d 'c=<script>x</script>')"
printf 'MZ' > "$W/x.jpg"; ok "bad upload" 403 "$(get 8.1.1.8 $B/ -F "f=@$W/x.jpg;filename=shell.php.jpg")"
ok "bad upload in array" 403 "$(get 8.1.1.8 $B/ -F "f[]=@$W/x.jpg;filename=a.jpg")"
ok "secret not logged" 0 "$(get 8.1.1.9 $B/ -d "password=' or 1=1 hunter2" >/dev/null; sql "SELECT COUNT(*) FROM {events} WHERE detail LIKE '%1=1%'")"

for i in 1 2 3; do get 8.2.2.2 "$B/?q=<script>" -g >/dev/null; done
ok "auto ban after repeated attacks" 403 "$(get 8.2.2.2 $B/)"
ok "other visitors not banned" 200 "$(get 8.2.2.3 $B/)"
for i in 1 2 3; do get 10.9.9.9 -g "$B/?q=<script>" >/dev/null; done
ok "private IP never auto-banned" 200 "$(get 10.9.9.9 $B/)"
for i in 1 2 3; do get "2001:db9:1:1::$i" -g "$B/?q=<script>" >/dev/null; done
ok "ipv6 /64 ban" 1 "$(sql "SELECT COUNT(*) FROM {ip_rules} WHERE cidr='2001:db9:1:1::/64'")"
ok "ipv6 neighbour banned" 403 "$(get 2001:db9:1:1::99 $B/)"

for i in $(seq 61); do r=$(get 8.3.3.3 $B/); done; ok "rate limit" 429 "$r"
for i in $(seq 4); do r=$(get 8.3.3.4 $B/login -d u=a); done; ok "login limit" 429 "$r"
for i in $(seq 20); do get 8.3.3.5 $B/ -d badpw=1 >/dev/null; done
ok "password guessing banned" 403 "$(get 8.3.3.5 $B/)"

ok "auto spam" 403 "$(get 8.4.4.1 $B/ -d 'm=online casino, casino bonus http://x.y')"
f=$(curl -s "$B/?form=1"); tok=$(sed -n 's/.*sa_form_token" value="\([^"]*\).*/\1/p' <<<"$f")
ok "too fast form" 403 "$(get 8.4.4.2 $B/ --data-urlencode "sa_form_token=$tok" -d 'contact=1&m=hi')"
sleep 2; get 8.4.4.3 $B/ --data-urlencode "sa_form_token=$tok" -d 'contact=1&m=hi' >/dev/null; ok "real form" SENT "$(cat "$W/body")"
for i in 1 2; do get 8.4.4.5 $B/ --data-urlencode "sa_form_token=$tok" -d 'contact=1&m=please look at my shop page https://shop.example.lk thanks' >/dev/null; done; ok "same form sent twice" SENT "$(cat "$W/body")"
get 8.4.4.4 $B/ -d 'contact=1&m=hi' >/dev/null; ok "form without token" SPAM "$(cat "$W/body")"
touch "$W/monitor"; ok "monitor mode lets through" 200 "$(get 8.5.5.5 -g "$B/?q=<script>")"; rm "$W/monitor"
ok "monitor event recorded" 1 "$(sql "SELECT COUNT(*) FROM {events} WHERE ip='8.5.5.5' AND action='monitor'")"

T="X-Agent-Token: $(printf 't%.0s' {1..32})"
ok "api no token" 401 "$(get 8.1.1.1 $A/api.php -d '{}')"
ok "api allow" '"action":"allow"' "$(curl -s $A/api.php -H "$T" -d '{"ip":"8.6.6.6","uri":"/a?b=1"}')"
ok "api block" '"action":"block"' "$(curl -s $A/api.php -H "$T" -d '{"ip":"8.6.6.6","uri":"/a?b=%3Cscript%3E"}')"
ok "api bad ip" 'error' "$(curl -s $A/api.php -H "$T" -d '{"ip":"zz"}')"

J="$W/jar"; adm() { curl -s -L -b "$J" -c "$J" -H 'X-Forwarded-For: 8.7.7.7' "$@"; }
csrf() { adm "$A/admin/index.php" | grep -o 'name="csrf" value="[^"]*' | head -1 | cut -d'"' -f4; }

ok "dashboard needs login" 'name="pass"' "$(adm "$A/admin/index.php?p=ips")"
postx() { local p=$1; shift; local k; k=$(csrf); curl -s -L -b "$J" -c "$J" -H 'X-Forwarded-For: 8.7.7.7' "$A/admin/index.php?p=$p" -d "csrf=$k" "$@"; }
ok "wrong password" 'notice bad' "$(postx home -d 'do=login&user=admin&pass=nope')"
r=$(postx home -d 'do=login&user=admin&pass=correct-horse-1'); ok "login" 'class="stats"' "$r"
[[ -n "${KEEP_HTML:-}" ]] && cp "$S/security-agent/admin/style.css" "$KEEP_HTML/" && echo "$r" > "$KEEP_HTML/home.html"
ok "csrf enforced" 0 "$(adm "$A/admin/index.php?p=ips" -d 'csrf=x&do=rule&ip=8.8.4.4&action=block' >/dev/null; sql "SELECT COUNT(*) FROM {ip_rules} WHERE cidr='8.8.4.4'")"
ok "own ip protected" 'notice bad' "$(postx ips -d 'do=rule&ip=8.7.7.0/24&action=block')"
ok "manual block" '9.9.9.0/24' "$(postx ips -d 'do=rule&ip=9.9.9.5/24&action=block&reason=<b>x')"
ok "output escaped" '&lt;b&gt;x' "$(adm "$A/admin/index.php?p=ips")"
ok "range blocked" 403 "$(get 9.9.9.77 $B/)"
postx ips -d 'do=rule&ip=9.9.9.77&action=allow' >/dev/null; ok "allow wins" 200 "$(get 9.9.9.77 $B/)"
ok "blocked admin can still open dashboard" 200 "$(get 8.2.2.2 $A/admin/index.php)"
(cd "$S/security-agent" && php cron.php unblock 8.2.2.2) >/dev/null; ok "cli unblock" 200 "$(get 8.2.2.2 $B/)"
adm "$A/admin/index.php?p=events&type=spam&lang=en" > "$W/ev"; ok "events page english" "Attacks and spam" "$(cat "$W/ev")"

ok "first scan is clean" "findings: 0" "$(cd "$S/security-agent" && php cron.php)"
echo '<?php eval($_POST["x"]);' > "$S/uploads/a.php"; echo '<?php // edit' >> "$S/index.php"
r=$(postx files -d do=scan); ok "scan finds shell" runs-visitor-input "$r"; ok "scan finds change" file-changed "$r"
[[ -n "${KEEP_HTML:-}" ]] && { echo "$r" > "$KEEP_HTML/files.html"; adm "$A/admin/index.php?p=home&lang=si" > "$KEEP_HTML/home.html"; }
id=$(sql "SELECT id FROM {findings} WHERE rule='runs-visitor-input'")
postx files -d "do=quarantine&id=$id" >/dev/null; ok "quarantined" gone "$([[ -e $S/uploads/a.php ]] || echo gone)"
postx files -d "do=restore&id=$id" >/dev/null; ok "restored" back "$([[ -e $S/uploads/a.php ]] && echo back)"
ok "no PHP errors" none "$(grep -E 'PHP (Warning|Fatal|Notice|Deprecated)' "$W/log" | head -5 || true)$(grep -qE 'PHP (Warning|Fatal|Notice|Deprecated)' "$W/log" || echo none)"
ok "agent never failed after install" none "$(grep -E 'request not checked' "$W/log" | head -3)$(grep -q 'request not checked' "$W/log" || echo none)"
echo "$((n-bad)) of $n HTTP tests passed"; exit $((bad>0))
