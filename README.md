# Reserva de AuditÃ³rios â€” IPUSP

Sistema institucional do Instituto de Psicologia da USP (IPComunica / Audiovisual) para solicitaÃ§Ã£o, triagem, aprovaÃ§Ã£o e agenda pÃºblica dos auditÃ³rios **Carolina Bori** e **Aurora Furtado**.

- **Stack:** Laravel 13 Â· PHP 8.4 Â· MariaDB 11 Â· `uspdev/laravel-usp-theme` (skin `ip`) Â· `uspdev/senhaunica-socialite` (sem Replicado)
- **DomÃ­nio de produÃ§Ã£o previsto:** `https://auditorios.sistemas.ip.usp.br`

## Desenvolvimento (stack Docker isolada)

```bash
docker compose -f compose.ipcomunica.yml up -d
docker compose -f compose.ipcomunica.yml exec app php artisan migrate --seed
docker compose -f compose.ipcomunica.yml exec app php artisan test
```

Durante o desenvolvimento no servidor, o container escuta apenas em `127.0.0.1:8085` (acesso via tÃºnel SSH):

```powershell
ssh -L 8085:127.0.0.1:8085 servidor-ipcomunica
# Abrir http://localhost:8085 no navegador
```
