/** GET com a sessão do GLPI. Resposta que não é JSON (sessão expirada, erro) vira mensagem para a tela. */
export async function getJson<T extends { version: number }>(url: string, version: number, signal?: AbortSignal): Promise<T> {
    const response = await fetch(url, { credentials: 'same-origin', signal, headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
    if (!response.ok || !(response.headers.get('content-type') ?? '').includes('application/json')) {
        throw new Error(`Não foi possível carregar os dados (${response.status}). Recarregue a página; a sessão pode ter expirado.`);
    }
    const data = (await response.json()) as T;
    if (data.version !== version) {
        throw new Error('A tela está desatualizada em relação ao servidor. Recarregue a página.');
    }
    return data;
}

/**
 * POST com a sessão do GLPI. O GLPI 11 exige o token no cabeçalho (o listener o preserva em chamadas AJAX);
 * o GLPI 12 não usa token e confere a origem da requisição, que o navegador envia sozinho.
 */
async function post<T>(url: string, body: BodyInit, headers: Record<string, string> = {}): Promise<T> {
    const token = document.querySelector<HTMLMetaElement>('meta[property="glpi:csrf_token"]')?.content;
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...(token ? { 'X-Glpi-Csrf-Token': token } : {}), ...headers },
        body,
    });
    const json = (response.headers.get('content-type') ?? '').includes('application/json') ? await response.json() : null;
    if (!response.ok || !json || json.ok === false) {
        throw new Error(json?.error || `Não foi possível gravar (${response.status}). Recarregue a página e tente de novo.`);
    }
    return json as T;
}

/** Campos de formulário (URLSearchParams ou FormData, quando há arquivo ou campo repetido). */
export const postForm = <T,>(url: string, fields: Record<string, string> | URLSearchParams | FormData): Promise<T> =>
    post<T>(url, fields instanceof FormData || fields instanceof URLSearchParams ? fields : new URLSearchParams(fields));

/** Corpo JSON, como o front/ajax.php espera. */
export const postJson = <T,>(url: string, payload: Record<string, unknown>): Promise<T> => post<T>(url, JSON.stringify(payload), { 'Content-Type': 'application/json' });
