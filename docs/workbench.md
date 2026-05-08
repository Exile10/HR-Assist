# Connecting a database GUI

The Docker stack publishes MySQL on **`127.0.0.1:3307`** (not 3306, to avoid
clashing with a host-level MySQL).

## MySQL Workbench

1. **+ Add Connection**.
2. **Hostname**: `127.0.0.1`
3. **Port**: `3307`
4. **Username**: `hr_assist`
5. Click **Store in Keychain** and enter password `secret`.
6. **Test Connection** → **OK**.

If you'd rather use the root user, the credentials are `root` / `rootsecret`.
Same host, same port.

## TablePlus / DBeaver / Sequel Ace

- Connection type: MySQL
- Host: `127.0.0.1`
- Port: `3307`
- User: `hr_assist`
- Password: `secret`
- Database: `hr_assist`

## "Access denied" troubleshooting

If your GUI returns `Access denied for user 'hr_assist'@'…'`, you are very
likely connecting to a *different* MySQL — the host's own installation
listening on `3306`. Make sure the GUI is pointing at port **`3307`**.

To confirm what's listening:

```bash
lsof -nP -iTCP -sTCP:LISTEN | grep -E '(3306|3307)'
```
