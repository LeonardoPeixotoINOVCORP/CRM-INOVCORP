# CRM SaaS

Sistema CRM multi-tenant desenvolvido com Laravel, Vue 3, Inertia.js e TypeScript.

## Funcionalidades

### Gestão de Contactos
- Empresas (Entities)
- Pessoas (People)
- Histórico de interações
- Associação entre empresas e contactos

### Gestão de Negócios
- Pipeline de vendas
- Etapas personalizáveis
- Valor previsto
- Probabilidade de fecho
- Timeline de atividades

### Atividades
- Chamadas
- Emails
- Reuniões
- Tarefas
- Follow-ups
- Conclusão e acompanhamento

### Automações
- Criação automática de atividades
- Regras baseadas em inatividade
- Regras para novos negócios
- Ações configuráveis

### Multi-Tenant
- Isolamento de dados por tenant
- Utilizadores e permissões por organização

### Segurança
- Autenticação Laravel
- Gestão de permissões
- Proteção CSRF
- Cloudflare Turnstile

---

## Stack Tecnológica

### Backend

- Laravel 12
- PHP 8.3+
- MySQL
- Eloquent ORM
- Spatie Permission

### Frontend

- Vue 3
- TypeScript
- Inertia.js
- Tailwind CSS
- shadcn/vue

### Ferramentas

- Vite
- Composer
- npm

---

## Requisitos

- PHP 8.3+
- Composer
- Node.js 20+
- MySQL 8+

---

## Instalação

### Clonar projeto

```bash
git clone https://github.com/LeonardoPeixotoINOVCORP/CRM-INOVCORP.git
cd crm
```

### Instalar dependências PHP

```bash
composer install
```

### Instalar dependências JavaScript

```bash
npm install
```

### Configurar ambiente

```bash
cp .env.example .env
```

Editar:

```env
APP_NAME=CRM
APP_ENV=local

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=crm
DB_USERNAME=root
DB_PASSWORD=
```

### Gerar chave

```bash
php artisan key:generate
```

### Executar migrations

```bash
php artisan migrate
```

### Executar seeders

```bash
php artisan db:seed
```

### Compilar frontend

Desenvolvimento:

```bash
npm run dev
```

Produção:

```bash
npm run build
```

### Iniciar servidor

```bash
php artisan serve
```


## Estrutura do Projeto

```text
app/
├── Http/
├── Models/
├── Services/
├── Console/
│   └── Commands/
├── Policies/
└── Providers/

resources/
├── js/
│   ├── pages/
│   ├── components/
│   └── layouts/

database/
├── migrations/
└── seeders/
```

---

