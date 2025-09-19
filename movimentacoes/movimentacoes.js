document.addEventListener('DOMContentLoaded', function () {
    const tipoSelect = document.getElementById('tipo');
    const solicitanteFields = document.getElementById('solicitante_fields');

    function toggleSolicitanteFields() {
        if (tipoSelect.value === 'saida') {
            solicitanteFields.style.display = 'block';
            document.getElementById('nome_solicitante').required = true;
            document.getElementById('numero_solicitante').required = true;
        } else {
            solicitanteFields.style.display = 'none';
            document.getElementById('nome_solicitante').required = false;
            document.getElementById('numero_solicitante').required = false;
        }
    }

    tipoSelect.addEventListener('change', toggleSolicitanteFields);

    // Inicializa no carregamento da página
    toggleSolicitanteFields();
});
function aplicarFiltros() {
    const produto = document.getElementById("filtro-produto").value.toLowerCase();
    const tipo = document.getElementById("filtro-tipo").value.toLowerCase();
    const quantidade = document.getElementById("filtro-quantidade").value;
    const dataInicio = document.getElementById("filtro-data-inicio").value;
    const dataFim = document.getElementById("filtro-data-fim").value;
    const nomeSolicitante = document.getElementById("filtro-nome-solicitante").value.toLowerCase();
    const numeroSolicitante = document.getElementById("filtro-numero-solicitante").value.toLowerCase();

    const linhas = document.querySelectorAll("tbody tr");

    linhas.forEach(linha => {
        const colunas = linha.querySelectorAll("td");
        const produtoCol = colunas[1].textContent.toLowerCase();
        const tipoCol = colunas[2].textContent.toLowerCase();
        const quantidadeCol = colunas[3].textContent;
        const dataCol = colunas[4].textContent; // formato: dd/mm/yyyy hh:mm
        const nomeSolicitanteCol = colunas[6].textContent.toLowerCase();
        const numeroSolicitanteCol = colunas[7].textContent.toLowerCase();

        let mostrar = true;

        if (produto && !produtoCol.includes(produto)) mostrar = false;
        if (tipo && tipo !== tipoCol) mostrar = false;
        if (quantidade && quantidade !== quantidadeCol) mostrar = false;

        if (dataInicio || dataFim) {
            const [dia, mes, ano] = dataCol.split(" ")[0].split("/");
            const dataMov = new Date(`${ano}-${mes}-${dia}`);
            if (dataInicio && new Date(dataInicio) > dataMov) mostrar = false;
            if (dataFim && new Date(dataFim) < dataMov) mostrar = false;
        }

        if (nomeSolicitante && !nomeSolicitanteCol.includes(nomeSolicitante)) mostrar = false;
        if (numeroSolicitante && !numeroSolicitanteCol.includes(numeroSolicitante)) mostrar = false;

        linha.style.display = mostrar ? "" : "none";
    });
}

function limparFiltros() {
    document.querySelectorAll(".filtros input, .filtros select").forEach(el => el.value = "");
    aplicarFiltros();
}

