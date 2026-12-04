[English](README.md) | [Português](README.pt.md)

![PHP](https://img.shields.io/badge/PHP-%20^8.3-777BB4)
![PHPStan-Level](https://img.shields.io/badge/PHPStan-Level%209-224488)
![Pest-php](https://img.shields.io/badge/Tests-Passed-019733)
![License](https://img.shields.io/badge/License-MIT-777)

# Http

Uma implementação HTTP leve e de alta performance para aplicações PHP reais.
Este pacote oferece objetos concretos de Request, Response, Uri e UploadedFile
em uma API simples, expressiva e previsível — próxima de frameworks express-style,
mas com design limpo, consistente e agnóstico de framework.

A biblioteca foca em clareza, ergonomia e tratamento prático de HTTP: ler entrada,
processar middleware e produzir saída. Toda dependência externa (filesystem,
streams de entrada, parâmetros de servidor) é encapsulada em seams mockáveis,
permitindo comportamento determinístico e testes sem esforço. O resultado é uma
camada HTTP rápida, mínima e confiável para APIs, microframeworks, routers e
arquiteturas modulares.

## ✨ Recursos

- **API HTTP expressiva e de alta performance**  
  Uma implementação limpa e prática inspirada em frameworks express-style,
  focada em como HTTP é usado em aplicações reais.

- **Request previsível**  
  Lê método, URI, headers, cookies, query params, body e uploads sem mágica e sem
  abstrações desnecessárias.

- **Parsing de URI mínimo e focado em API**  
  Apenas os componentes que importam para roteamento e despacho: path e query.
  Sem reconstruir host, scheme ou port a menos que explicitamente fornecido.

- **Operações de filesystem e entrada mockáveis**  
  `is_dir()`, `rename()`, `move_uploaded_file()` e `php://input` são encapsulados
  em métodos protegidos, tornando toda a camada HTTP testável.

- **UploadedFile preciso**  
  Metadados fortemente tipados (name, type, tmp_name, error, size) e lógica segura
  de movimentação/renomeação — compatível com PHPStan nível 9.

- **Response builder limpo e expressivo**  
  Status, headers e body diretos, desenhados para clareza e performance.

- **Helpers convenientes para padrões comuns**  
  Métodos para JSON, texto puro e saída crua reduzem boilerplate e melhoram a
  legibilidade em fluxos express-style.

- **Zero dependências**  
  Implementação em PHP puro que pode ser adotada por qualquer router,
  microframework ou servidor HTTP customizado.

---

## 📦 Instalação

```bash
composer require stougeiro/http
```

## 🚀 Exemplo de uso

```php
use STDW\Contract\Http\MiddlewareInterface;
use STDW\Contract\Http\RequestInterface;
use STDW\Contract\Http\ResponseInterface;
use Closure;

class SimpleMiddleware implements MiddlewareInterface
{
    public function process(
      RequestInterface $request,
      ResponseInterface $response,
      Closure $next): ResponseInterface
    {
        // Pré-processamento...
        return $next($request, $response);
        // Ou pós-processamento...
    }
}
```

```php
use STDW\Http\Handler\RequestHandler;
use STDW\Http\Middleware\MiddlewareManager;
use STDW\Http\Request;
use STDW\Http\Response;

$manager = new MiddlewareManager;
$manager->add(new SimpleMiddleware);

$request = new Request;
$response = new Response;
$handler = new RequestHandler($manager);

$result = $handler->handle($request, $response);
echo $result->send();
```

### Re-tipando uma response

`from()` copia o que o destino consegue internalizar, mantendo as assinaturas dos
construtores intactas:

```php
use STDW\Http\Response;
use STDW\Http\Response\EmptyResponse;
use STDW\Http\Response\JsonResponse;

$accumulated = new Response(404, ['X-Request-Id' => 'abc'], '<h1>Not found</h1>');
$accumulated->withCookie('sid', 'abc123');

// 404 HTML -> 204 No Content: headers e cookies são mantidos; status/body pertencem ao destino
$empty = (new EmptyResponse())->from($accumulated);

// apenas um body JSON válido é copiado; caso contrário o destino mantém o padrão
$json = (new JsonResponse())->from($accumulated);
```

`from()` retorna a instância destino, então middlewares que já rodaram continuam
segurando referência ao objeto de origem. Re-tipe o mais cedo possível, no
middleware que decide a representação.

---

## 🧠 Por quê?

Porque tratamento HTTP do mundo real se beneficia de uma abordagem mais simples,
expressiva e orientada a performance do que os modelos altamente abstratos e
baseados em streams comuns em padrões formais. Embora esses modelos ofereçam rigor
conceitual, fluxos request/response do dia a dia raramente precisam desse nível de
complexidade.

Esta biblioteca foca intencionalmente em:

- **Ciclo de vida prático de request**  
  Ler entrada, processar middleware e produzir saída — sem imutabilidade
  artificial ou abstrações pesadas.

- **Ergonomia express-like**  
  Uma API direta que espelha como desenvolvedores pensam sobre HTTP: path,
  query, body, headers e arquivos.

- **Comportamento previsível e explícito**  
  Sem transformações ocultas, sem adivinhar ambiente, sem reconstruir URLs
  completas a menos que solicitado.

- **Performance e simplicidade**  
  Overhead mínimo, zero dependências e design otimizado para roteamento rápido e
  processamento eficiente de requests.

- **Testabilidade máxima**  
  Toda dependência externa é encapsulada em um seam mockável, permitindo testes
  determinísticos sem hacks de filesystem ou manipulação de estado global.

---

## 🤝 Contribuições

Contribuições são bem-vindas.
Fique à vontade para abrir issues ou enviar pull requests.

<br>

[<img src="https://cdn.buymeacoffee.com/buttons/v2/default-yellow.png" width="170"/>](https://www.buymeacoffee.com/stougeiro)
