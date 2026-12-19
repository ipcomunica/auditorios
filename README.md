# Reserva de Auditórios — IPUSP

Sistema institucional do Instituto de Psicologia da USP (IPComunica / Audiovisual) para solicitação, triagem, aprovação e agenda pública dos auditórios **Carolina Bori** e **Aurora Furtado**.

- **Stack:** Laravel 13 · PHP 8.4 · MariaDB 11 · `uspdev/laravel-usp-theme` (skin `ip`) · `uspdev/senhaunica-socialite` (sem Replicado)
- **Domínio de produção previsto:** `https://auditorios.sistemas.ip.usp.br`

## Desenvolvimento (stack Docker isolada)

```bash
docker compose -f compose.ipcomunica.yml up -d
docker compose -f compose.ipcomunica.yml exec app php artisan migrate --seed
docker compose -f compose.ipcomunica.yml exec app php artisan test
```

Durante o desenvolvimento no servidor, o container escuta apenas em `127.0.0.1:8085` (acesso via túnel SSH):

```powershell
ssh -L 8085:127.0.0.1:8085 servidor-ipcomunica
# Abrir http://localhost:8085 no navegador
```
