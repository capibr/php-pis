<p align="center">
  <a href="https://capibr.github.io/bibliotecas/pis"><img src="https://raw.githubusercontent.com/capibr/.github/main/assets/brand/logo.svg" width="96" alt="Capi, a capivara da Capibr"></a>
</p>

<h1 align="center">capibr/pis</h1>

<p align="center">
  <strong>Validação, formatação e geração de PIS/PASEP para PHP.</strong><br>
  Offline, sem dependências de terceiros e com a mesma API em TypeScript, Python e Java.
</p>

<p align="center">
  <a href="https://packagist.org/packages/capibr/pis"><img src="https://img.shields.io/packagist/v/capibr/pis?style=flat-square&color=1F9D55&label=packagist" alt="Versão no Packagist"></a>
  <a href="https://github.com/capibr/br/actions/workflows/ci.yml"><img src="https://img.shields.io/github/actions/workflow/status/capibr/br/ci.yml?branch=main&style=flat-square&label=CI" alt="CI"></a>
  <a href="https://github.com/capibr/br/actions/workflows/ci.yml"><img src="https://img.shields.io/badge/cobertura-100%25-1F9D55?style=flat-square" alt="Cobertura 100%"></a>
  <a href="https://www.php.net"><img src="https://img.shields.io/packagist/dependency-v/capibr/pis/php?style=flat-square&color=15402A&label=php" alt="PHP"></a>
  <a href="https://github.com/capibr/br/blob/main/packages/php/pis/LICENSE"><img src="https://img.shields.io/badge/licen%C3%A7a-MIT-0E2A1B?style=flat-square" alt="Licença MIT"></a>
</p>

<p align="center">
  <a href="https://capibr.github.io/bibliotecas/pis"><b>Documentação</b></a> ·
  <a href="https://capibr.github.io/ferramentas/#pis">Testar no navegador</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/js/pis">TypeScript</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/python/pis">Python</a> ·
  <a href="https://github.com/capibr/br/tree/main/packages/java/pis">Java</a>
</p>

<br>

O mesmo número serve de NIT e NIS, então o pacote valida todos eles. Confere o tamanho, as
sequências reservadas (`111.11111.11-1`) e o dígito verificador (módulo 11 com pesos 3, 2, 9, 8, 7,
6, 5, 4, 3 e 2).

## Instalação

```sh
composer require capibr/pis
```

PHP 8.3 ou mais recente. Sem dependências além de
[`capibr/core`](https://github.com/capibr/br/tree/main/packages/php/core).

## Uso

Atalhos estáticos, os mesmos helpers do pacote TypeScript com o sufixo `Value`:

```php
use Capibr\Pis\Pis;

Pis::isValidValue('329.95061.58-9'); // true
Pis::isValidValue('329.95061.58-0'); // false
Pis::formatValue('32995061589');     // '329.95061.58-9'
Pis::stripValue('329.95061.58-9');   // '32995061589'
Pis::generate();                     // um PIS válido, sem máscara
Pis::generate(true);                 // um PIS válido, com máscara

$result = Pis::validateValue('329.95061.58-0');
$result->valid;          // false
$result->reason?->value; // 'bad_check_digit'
$result->normalized;     // '32995061580'
```

Com o objeto você tem listas de permissão e de bloqueio e a versão que lança exceção:

```php
use Capibr\Core\Exceptions\ValidationException;
use Capibr\Pis\Pis;

(new Pis('329.95061.58-9'))->denyList(['32995061589'])->validate()->reason; // ReasonCode::Denied
(new Pis('111.11111.11-1'))->allowList(['111.11111.11-1'])->isValid();      // true

try {
    (new Pis('111.11111.11-1'))->validateOrFail();
} catch (ValidationException $e) {
    $e->reason; // ReasonCode::KnownInvalid
}
```

As listas comparam sem máscara: `'329.95061.58-9'` e `'32995061589'` são o mesmo valor. A lista
de permissão vence tudo, inclusive o dígito verificador.

## API

| PHP                                 | TypeScript    | O que faz                                                                                |
| ----------------------------------- | ------------- | ---------------------------------------------------------------------------------------- |
| `Pis::isValidValue($v)`             | `isValid(v)`  | `true` quando é um PIS válido, com ou sem máscara                                        |
| `Pis::validateValue($v)`            | `validate(v)` | `ValidationResult` com `valid`, `reason`, `normalized` e `meta` (sempre `null`)          |
| `Pis::formatValue($v)`              | `format(v)`   | Aplica a máscara `000.00000.00-0`; o que não cabe na máscara volta só sem os separadores |
| `Pis::stripValue($v)`               | `strip(v)`    | Tira tudo o que não é dígito                                                             |
| `Pis::generate($formatted = false)` | `generate(f)` | Um PIS válido e aleatório, para dados de teste                                           |
| `new Pis($v)`                       | `new Pis(v)`  | Mesmo comportamento, com `allowList()`, `denyList()`, `validateOrFail()` e `raw()`       |

### Motivos de rejeição

Os valores de `Capibr\Core\Contracts\ReasonCode`, na ordem em que são verificados (as listas vêm
antes do cálculo):

| `reason`          | Quando                                                         |
| ----------------- | -------------------------------------------------------------- |
| `denied`          | O valor está na lista de bloqueio                              |
| `wrong_length`    | Não sobram 11 dígitos depois de tirar o resto                  |
| `known_invalid`   | Os 11 dígitos são iguais (`000.00000.00-0` a `999.99999.99-9`) |
| `bad_check_digit` | O dígito verificador não bate                                  |

O dígito verificador é 11 menos o resto da soma ponderada por 11; quando dá 10 ou 11, vira 0.

`generate()` serve para dados de teste: os números passam na validação, mas são aleatórios e
podem coincidir com o PIS de uma pessoa real.

## Licença

[MIT](https://github.com/capibr/br/blob/main/packages/php/pis/LICENSE) · Parte da
[Capibr](https://github.com/capibr), ferramentas abertas para o que só existe no Brasil.
