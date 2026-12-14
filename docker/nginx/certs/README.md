# Certificados TLS

Coloque aqui os arquivos usados pelo Nginx de produção:

- `fullchain.pem` — certificado (ou cadeia completa).
- `privkey.pem` — chave privada.

Esses arquivos são ignorados pelo Git. Para um teste local, gere um
certificado autoassinado:

```bash
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout docker/nginx/certs/privkey.pem \
  -out docker/nginx/certs/fullchain.pem \
  -subj "/CN=localhost"
```

Em produção, use Let's Encrypt (ou o certificado do seu provedor) e mantenha
o desafio ACME na porta 80, que já está previsto em `docker/nginx/prod.conf`.
