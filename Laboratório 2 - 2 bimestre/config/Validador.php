<?php
/**
 * Validações feitas no SERVIDOR (o HTML pode ser burlado).
 */
class Validador
{
    public const SITUACAO_VEICULO = ['Disponível', 'Alugado', 'Em Manutenção'];

    /** Remove hífen/espaços e coloca em maiúsculas: "abc-1d23" -> "ABC1D23". */
    public static function normalizarPlaca(string $placa): string
    {
        return strtoupper(preg_replace('/[\s\-]/', '', $placa));
    }

    /** Aceita padrão antigo (ABC1234) e Mercosul (ABC1D23). */
    public static function placa(string $placa): bool
    {
        return (bool) preg_match('/^[A-Z]{3}[0-9][A-Z0-9][0-9]{2}$/', $placa);
    }

    public static function ano(mixed $ano): bool
    {
        $ano = filter_var($ano, FILTER_VALIDATE_INT);
        return $ano !== false && $ano >= 1950 && $ano <= (int) date('Y') + 1;
    }

    public static function email(string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function somenteDigitos(string $valor): string
    {
        return preg_replace('/\D/', '', $valor);
    }

    /** CPF com cálculo dos dígitos verificadores. */
    public static function cpf(string $cpf): bool
    {
        $cpf = self::somenteDigitos($cpf);
        if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
            return false;
        }
        for ($t = 9; $t < 11; $t++) {
            $soma = 0;
            for ($i = 0; $i < $t; $i++) {
                $soma += (int) $cpf[$i] * (($t + 1) - $i);
            }
            $digito = ((10 * $soma) % 11) % 10;
            if ((int) $cpf[$t] !== $digito) {
                return false;
            }
        }
        return true;
    }

    public static function cnh(string $cnh): bool
    {
        return (bool) preg_match('/^\d{11}$/', self::somenteDigitos($cnh));
    }

    /** Data no formato Y-m-d e existente no calendário. */
    public static function data(string $data): bool
    {
        $d = DateTime::createFromFormat('!Y-m-d', $data);
        return $d !== false && $d->format('Y-m-d') === $data;
    }

    /** true se $fim for estritamente posterior a $inicio. */
    public static function dataPosterior(string $inicio, string $fim): bool
    {
        return self::data($inicio) && self::data($fim) && $fim > $inicio;
    }

    public static function inteiroPositivo(mixed $v): int|false
    {
        return filter_var($v, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    }
}
