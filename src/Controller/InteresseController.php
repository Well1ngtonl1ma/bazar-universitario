<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\Controller;
use App\Model\Interesse;
use App\Model\Item;

/**
 * CREATE, UPDATE e DELETE de interesses (o READ aparece na tela de
 * detalhes do item e no painel).
 *
 * Regras de negócio:
 *  - só usuário logado;
 *  - o dono não pode se interessar pelo próprio item;
 *  - só itens "disponível" recebem interesse novo;
 *  - editar/cancelar: apenas o autor do interesse (conferido no controller e no SQL).
 */
class InteresseController extends Controller
{
    /** Para onde voltar depois de editar/cancelar (lista fechada: evita redirecionamento arbitrário). */
    private const DESTINOS = ['detalhes', 'dashboard'];

    /** POST /interesses/criar */
    public function criar(): void
    {
        $this->exigirLogin();
        $this->validarCsrf();

        $item      = $this->buscarItemOuVoltar($this->lerInt('item_id'));
        $usuarioId = $this->idUsuarioLogado();
        $voltar    = '/itens/detalhes?id=' . $item->getId();
        $mensagem  = trim((string) ($_POST['mensagem'] ?? ''));

        if ($item->pertenceA($usuarioId)) {
            $this->flash('warning', 'Você não pode manifestar interesse no seu próprio item.');
            $this->redirect($voltar);
        }
        if (!$item->estaDisponivel()) {
            $this->flash('warning', 'Este item não está mais disponível.');
            $this->redirect($item->estaConcluido() ? '/' : $voltar);
        }

        $erros = Interesse::validarMensagem($mensagem);
        if ($erros !== []) {
            $this->voltarComErro($voltar, implode(' ', $erros), ['mensagem' => $mensagem]);
        }

        if (Interesse::criar($item->getId(), $usuarioId, $mensagem)) {
            $this->flash('success', 'Interesse registrado! O anunciante verá seu nome, e-mail e recado para combinar a entrega.');
        } else {
            $this->flash('info', 'Você já havia manifestado interesse neste item.');
        }
        $this->redirect($voltar);
    }

    /** POST /interesses/editar */
    public function atualizar(): void
    {
        $this->exigirLogin();
        $this->validarCsrf();

        $interesse = $this->carregarInteresseDoUsuario($this->lerInt('id'));
        $voltar    = $this->destino((int) $interesse['item_id']);
        $mensagem  = trim((string) ($_POST['mensagem'] ?? ''));

        $erros = Interesse::validarMensagem($mensagem);
        if ($erros !== []) {
            $this->voltarComErro($voltar, implode(' ', $erros), ['mensagem' => $mensagem]);
        }

        Interesse::atualizarMensagem((int) $interesse['id'], $this->idUsuarioLogado(), $mensagem);

        $this->flash('success', 'Recado atualizado.');
        $this->redirect($voltar);
    }

    /** POST /interesses/excluir */
    public function excluir(): void
    {
        $this->exigirLogin();
        $this->validarCsrf();

        $interesse = $this->carregarInteresseDoUsuario($this->lerInt('id'));
        $voltar    = $this->destino((int) $interesse['item_id']);

        Interesse::excluir((int) $interesse['id'], $this->idUsuarioLogado());

        $this->flash('success', 'Interesse cancelado. O anunciante não verá mais seus dados neste item.');
        $this->redirect($voltar);
    }

    // =========================================================
    // Auxiliares privados
    // =========================================================

    private function lerInt(string $campo): int
    {
        $valor = filter_var($_POST[$campo] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $valor === false ? 0 : $valor;
    }

    private function buscarItemOuVoltar(int $id): Item
    {
        $item = $id > 0 ? Item::buscarPorId($id) : null;
        if ($item === null) {
            $this->flash('warning', 'Item não encontrado.');
            $this->redirect('/');
        }
        return $item;
    }

    /**
     * REGRA DE SEGURANÇA: só devolve o interesse se ele for do usuário logado.
     *
     * @return array{id:int, item_id:int, usuario_id:int, mensagem:?string, criado_em:string}
     */
    private function carregarInteresseDoUsuario(int $id): array
    {
        $interesse = $id > 0 ? Interesse::buscarPorId($id) : null;

        if ($interesse === null || (int) $interesse['usuario_id'] !== $this->idUsuarioLogado()) {
            $this->flash('danger', 'Interesse não encontrado ou não pertence a você.');
            $this->redirect('/dashboard');
        }
        return $interesse;
    }

    /** Volta para o painel ou para o item, conforme o formulário pediu. */
    private function destino(int $itemId): string
    {
        $pedido = (string) ($_POST['voltar'] ?? 'detalhes');
        if (!in_array($pedido, self::DESTINOS, true) || $pedido === 'dashboard') {
            return '/dashboard';
        }
        // Item concluído não abre para quem não é dono: nesse caso, painel
        $item = Item::buscarPorId($itemId);
        return ($item !== null && !$item->estaConcluido()) ? '/itens/detalhes?id=' . $itemId : '/dashboard';
    }
}
