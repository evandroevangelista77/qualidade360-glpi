import { useCallback, useEffect, useState } from 'react';
import { getJson } from './api';

/** Carrega o DTO de uma tela; `reload` refaz a busca depois de gravar algo. */
export function useData<T extends { version: number }>(url: string, version: number) {
    const [data, setData] = useState<T | null>(null);
    const [error, setError] = useState('');
    const [turn, setTurn] = useState(0);
    useEffect(() => {
        const abort = new AbortController();
        setError('');
        getJson<T>(url, version, abort.signal)
            .then(setData)
            .catch((e: Error) => e.name !== 'AbortError' && setError(e.message));
        return () => abort.abort();
    }, [url, version, turn]);
    const reload = useCallback(() => setTurn((n) => n + 1), []);
    return { data, error, reload };
}
