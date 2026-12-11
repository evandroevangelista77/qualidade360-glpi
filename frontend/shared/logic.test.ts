import { describe, expect, it } from 'vitest';
import { groupRows, pageUrl, pctColor } from './logic';

describe('logic', () => {
    it('monta o endereço de outra tela a partir da API', () => {
        expect(pageUrl('/plugins/qualidade360/front/api.php', 'documento', 'id=7')).toBe('/plugins/qualidade360/front/documento.php?id=7');
    });
    it('colore a ciência por faixa', () => {
        expect(pctColor(null)).toBe('#868e96');
        expect(pctColor(100)).toBe('#2f9e44');
        expect(pctColor(70)).toBe('#f08c00');
        expect(pctColor(10)).toBe('#e03131');
    });
    it('agrupa em ordem alfabética e nomeia o vazio', () => {
        const groups = groupRows([{ a: 'RH' }, { a: '' }, { a: 'Engenharia' }], (r) => r.a, () => '#000');
        expect(groups.map((g) => g.title)).toEqual(['Engenharia', 'RH', 'Sem classificação']);
    });
});
