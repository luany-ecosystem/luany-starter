<!-- luany:begin -->
# Projeto Luany — notas para assistentes de código

Esta é uma aplicação PHP **Luany** (não é Laravel nem Symfony). O Luany tem APIs próprias: não use Eloquent, Blade, Artisan nem facades do Laravel. Em caso de dúvida, leia o código em `vendor/luany/` ou a documentação: https://github.com/luany-ecosystem/docs

## Projeto

- Pacotes: `luany/database` ^1.16, `luany/framework` ^1.22, `luany/lte` ^1.5, `luany/pt` ^1.4
- Base de dados: `sqlite` (DB_CONNECTION)
- Língua do código e das vistas: **português** (`LUANY_SYNTAX=pt`) — PHP com o `luany/pt`

## Estrutura

| Pasta | Conteúdo |
|---|---|
| `app/Controllers/` | Controladores (`App\Controllers`), que estendem `App\Controllers\Controller` |
| `app/Models/` | Modelos |
| `app/Http/Middleware/` | Middleware |
| `routes/*.php` | Rotas (`routes/http.php` primeiro, depois os outros por ordem alfabética) |
| `views/` | Templates LTE (`.lte`): `pages.inicio` → `views/pages/inicio.lte` |
| `database/migrations/`, `database/seeders/` | Migrações e seeders |
| `config/*.php` | Configuração, lida com `config('ficheiro.chave')` |
| `tests/` | Testes PHPUnit |

## Convenções

- Escreva o PHP com a API portuguesa do `luany/pt` (os nomes ingleses também funcionam, mas mantenha um estilo por ficheiro):
  - Rotas: `use Luany\Pt\Rota;` — `Rota::get('/produtos', [ProdutoControlador::class, 'index'])->nome('produtos.index');`
  - Controladores: `ProdutoControlador`; helpers `vista()`, `redirecionar()`, `validar()`, `sessao()`, `abortar()`, `traduzir()`.
  - Modelos estendem `Luany\Pt\Modelo`: `protected string $tabela = 'produtos';`, `protected array $preenchiveis = [...]`; `Produto::encontrar($id)`, `Produto::criar([...])`, `->guardar()`, `Produto::consulta()->onde('preco', '<', 10)->obter()`.
  - Migrações: `Esquema::para($pdo)->criar('produtos', function (Tabela $t) { $t->id(); $t->texto('nome'); $t->marcasTempo(); });`
- Vistas: LTE com diretivas em português — `@se`/`@senao`/`@fimse`, `@paracada`/`@fimparacada`, `@estende`, `@secao`/`@fimsecao`, `@incluir`. Não as misture com diretivas inglesas no mesmo ficheiro.
- Formulários: todo o formulário POST/PUT/PATCH/DELETE precisa de `@csrf` (campo `_token`; AJAX: cabeçalho `X-CSRF-TOKEN`, com o token num `<meta>` posto na stack `head` dessa página, nunca no layout: `csrf_token()` abre uma sessão).
- Regras de validação podem ser escritas em português: `obrigatorio|texto|max:150`.
- Quem pode fazer o quê: `autorizar('atualizar', $produto)` (403) e `pode('atualizar', $produto)` perguntam a `App\Policies\ProdutoPolicy::atualizar($utilizador, $produto)`. Verifique no controlador, não só na vista.
- Uploads: `$caminho = armazenamento('public')->guardarEnviado('avatares', $dados['avatar'])` depois de validar; `armazenamento('public')->url($caminho)`. `armazenamento()` é privado: envie com `armazenamento()->descarregar($caminho)`. Nunca use `move_uploaded_file()` nem o nome dado pelo visitante.
- Trabalho demorado: uma classe em `app/Jobs/` que estende `Luany\Pt\Tarefa`, com `executar()`, e `despachar(new EnviarFatura($fatura))`. Pode correr duas vezes. Tarefas a horas certas ficam em `bootstrap/schedule.php`: `agenda()->tarefa(new EnviarRelatorio())->diariamente('08:00');`.
- Email: `correio($email)->assunto('…')->enviar('emails.fatura', [...])`. Quem iniciou sessão: `autenticacao()->utilizador()`. Cache: `lembrar('chave', 600, fn () => …)`. Clientes de API: `chavesApi()` e o middleware `AuthenticateToken`.

## Comandos

- Gere código com a CLI e veja primeiro o plano: `luany criar:controlador Produto --dry-run`, depois sem `--dry-run`. Também `criar:modelo`, `criar:migracao`, `criar:funcionalidade Produto nome:texto preco:decimal` (modelo + migração + controlador + vistas + rotas).
- Verificar: `luany vista:verificar` (erros nos templates), `luany rota:listar`, `luany migrar:estado`, `vendor/bin/phpunit`.
- Saída para máquinas: junte `--json` à maioria dos comandos.

## Nunca

- Ler, mostrar ou copiar valores do `.env` / `.env.*` (segredos). Use o `.env.example` para saber os nomes das variáveis.
- Correr `luany migrar:recriar` ou `migrar:reverter` sem perguntar: apagam dados.
- Editar `vendor/` ou `storage/cache/`, ou pôr ficheiros `.php` em `views/`.

_Gerado pelo `luany ia:contexto` — a parte entre os marcadores luany é reescrita por esse comando; escreva as suas notas fora dela._
<!-- luany:end -->
