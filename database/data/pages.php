<?php

/*
| Default text of the institutional pages (docs/03 §3.11), inserted by the migration and editable in
| the admin panel. Tokens are replaced when the page is shown: {loja} {empresa} {cnpj} {endereco}
| {email} {arrependimento} {troca} {defeito}. Legal pages must be reviewed by the client's lawyer.
*/

return [
    'sobre' => ['Sobre nós', 'Conheça a {loja}: tênis originais com entrega para todo o Brasil.', <<<'HTML'
<p>A <strong>{loja}</strong> nasceu para facilitar a escolha do tênis certo para cada passo: corrida, treino, dia a dia e os pequenos.</p>
<p>Trabalhamos só com produtos originais, com nota fiscal, e enviamos para todo o Brasil.</p>
<h2>Nossos compromissos</h2>
<ul><li>Preço claro, sem surpresas no checkout.</li><li>Troca fácil em até {troca} dias após o recebimento.</li><li>Atendimento por e-mail e WhatsApp.</li></ul>
<p>{empresa} · CNPJ {cnpj} · {endereco}</p>
HTML],
    'como-comprar' => ['Como comprar', 'Passo a passo para comprar na {loja}.', <<<'HTML'
<h2>1. Escolha o tênis</h2><p>Use o menu, a busca ou os filtros de tamanho, cor, marca e preço. Na página do produto, escolha a cor e o tamanho.</p>
<h2>2. Confira o carrinho</h2><p>Calcule o frete pelo CEP e aplique o seu cupom, se tiver.</p>
<h2>3. Finalize</h2><p>Entre ou crie a sua conta, informe o endereço, escolha a entrega e pague com Pix, cartão ou boleto.</p>
<h2>4. Acompanhe</h2><p>Você recebe e-mails a cada etapa e pode acompanhar tudo em <a href="/conta/pedidos">Meus pedidos</a>.</p>
HTML],
    'formas-de-pagamento' => ['Formas de pagamento', 'Pix com desconto, cartão em até 10x e boleto.', <<<'HTML'
<h2>Pix</h2><p>Aprovação na hora e desconto exclusivo. O código vale por tempo limitado; depois disso o pedido é cancelado.</p>
<h2>Cartão de crédito</h2><p>Visa, Mastercard, Elo, Amex e Hipercard, com parcelamento sem juros conforme o valor do pedido. Os dados do cartão são digitados em campos seguros do Mercado Pago e nunca passam pelos nossos servidores.</p>
<h2>Boleto</h2><p>Pagamento em qualquer banco ou app. A compensação leva até 3 dias úteis.</p>
HTML],
    'frete-e-entrega' => ['Frete e entrega', 'Prazos, valores e rastreio das entregas.', <<<'HTML'
<p>Calcule o frete pelo CEP na página do produto ou no carrinho. O prazo conta a partir da aprovação do pagamento e inclui o tempo de separação.</p>
<h2>Rastreio</h2><p>Quando o pedido é enviado, você recebe o código de rastreio por e-mail e em <a href="/conta/pedidos">Meus pedidos</a>.</p>
<h2>Ausência no endereço</h2><p>A transportadora faz novas tentativas. Se o pedido voltar, falamos com você para reenviar.</p>
HTML],
    'trocas-e-devolucoes' => ['Trocas e devoluções', 'Como trocar ou devolver um produto.', <<<'HTML'
<h2>Arrependimento</h2><p>Você pode desistir da compra em até <strong>{arrependimento} dias</strong> após o recebimento (Código de Defesa do Consumidor, art. 49). Devolvemos o valor integral, inclusive o frete.</p>
<h2>Troca de tamanho ou modelo</h2><p>Em até <strong>{troca} dias</strong> após o recebimento, com o produto sem uso e na embalagem original.</p>
<h2>Defeito</h2><p>Em até <strong>{defeito} dias</strong> (CDC, art. 26). Analisamos o produto e trocamos ou devolvemos o valor.</p>
<h2>Como pedir</h2><p>Acesse <a href="/conta/pedidos">Meus pedidos</a>, abra o pedido e clique em "Solicitar troca ou devolução". Enviamos a etiqueta de postagem por e-mail.</p>
HTML],
    'privacidade' => ['Política de privacidade', 'Como a {loja} trata os seus dados pessoais (LGPD).', <<<'HTML'
<p>Esta política explica como a {empresa} (CNPJ {cnpj}), controladora dos dados da {loja}, trata os seus dados pessoais conforme a Lei 13.709/2018 (LGPD).</p>
<h2>Dados que coletamos</h2><ul><li>Cadastro: nome, e-mail, CPF, telefone e data de nascimento (opcional).</li><li>Entrega: endereços.</li><li>Compras: pedidos, pagamentos (sem dados completos de cartão) e trocas.</li><li>Navegação: cookies necessários e, com o seu consentimento, de desempenho e marketing.</li></ul>
<h2>Finalidades e bases legais</h2><ul><li>Processar e entregar pedidos, emitir nota fiscal e prevenir fraude: execução de contrato e obrigação legal.</li><li>Atendimento e trocas: execução de contrato.</li><li>E-mails de ofertas: consentimento, que você pode retirar a qualquer momento.</li><li>Medição de audiência e anúncios (Google e Meta): consentimento pelo banner de cookies.</li></ul>
<h2>Compartilhamento</h2><p>Só com quem precisa para a compra acontecer: gateway de pagamento (Mercado Pago), transportadoras (Correios/Melhor Envio), serviço de envio de e-mails, sistema fiscal (ERP) e, se você permitir, Google e Meta. Não vendemos dados.</p>
<h2>Retenção</h2><p>Dados de pedidos são guardados pelo prazo fiscal de 5 anos. Ao excluir a conta, os demais dados pessoais são anonimizados.</p>
<h2>Seus direitos</h2><p>Em <a href="/conta/dados">Meus dados</a> você pode baixar, corrigir e excluir os seus dados. Também pode pedir informações sobre o tratamento e revogar consentimentos.</p>
<h2>Encarregado (DPO)</h2><p>Fale com o encarregado pelo e-mail <a href="mailto:{email}">{email}</a>.</p>
HTML],
    'cookies' => ['Política de cookies', 'Quais cookies a {loja} usa e como mudar suas preferências.', <<<'HTML'
<h2>Necessários</h2><p>Mantêm a sessão, o carrinho e a segurança do site (proteção contra CSRF). Não podem ser desligados.</p>
<h2>Desempenho</h2><p>Google Analytics 4: mede visitas e uso do site de forma agregada. Só são carregados com o seu consentimento.</p>
<h2>Marketing</h2><p>Meta Pixel: mede o resultado de anúncios. Só são carregados com o seu consentimento.</p>
<h2>Como mudar</h2><p>Use o link "Preferências de cookies" no rodapé de qualquer página. Sua escolha vale por 6 meses.</p>
HTML],
    'termos' => ['Termos de uso', 'Condições de uso do site e das compras na {loja}.', <<<'HTML'
<p>Ao usar o site da {loja}, mantido por {empresa} (CNPJ {cnpj}, {endereco}), você concorda com estes termos.</p>
<h2>Cadastro</h2><p>Os dados informados devem ser verdadeiros. Você é responsável pela guarda da sua senha.</p>
<h2>Preços e estoque</h2><p>Preços e disponibilidade podem mudar sem aviso. O valor válido é o mostrado no resumo antes do pagamento.</p>
<h2>Pedidos</h2><p>O pedido é confirmado após a aprovação do pagamento. Podemos cancelar pedidos com indício de fraude, com devolução integral.</p>
<h2>Trocas</h2><p>Veja a página <a href="/trocas-e-devolucoes">Trocas e devoluções</a>.</p>
<h2>Contato</h2><p><a href="mailto:{email}">{email}</a></p>
HTML],
    'faq' => ['Perguntas frequentes', 'Respostas rápidas sobre pedidos, pagamento, entrega e trocas.', <<<'HTML'
<h2>Os produtos são originais?</h2><p>Sim. Todos os produtos são originais e vão com nota fiscal.</p>
<h2>Qual é o prazo de entrega?</h2><p>Depende do CEP e da forma de envio. Calcule na página do produto ou no carrinho.</p>
<h2>Quais são as formas de pagamento?</h2><p>Pix com desconto, cartão de crédito parcelado e boleto.</p>
<h2>Como faço para trocar?</h2><p>Em Meus pedidos, abra o pedido e solicite a troca em até {troca} dias após o recebimento.</p>
<h2>Posso desistir da compra?</h2><p>Sim, em até {arrependimento} dias após o recebimento, com devolução integral.</p>
<h2>Como acompanho o meu pedido?</h2><p>Pelo código de rastreio enviado por e-mail ou em Meus pedidos.</p>
HTML],
    'contato' => ['Contato', 'Fale com a {loja} por e-mail, WhatsApp ou formulário.', <<<'HTML'
<p>Atendimento de segunda a sexta, das 9h às 18h. Respondemos os e-mails em até 1 dia útil.</p>
<p>E-mail: <a href="mailto:{email}">{email}</a></p>
HTML],
];
