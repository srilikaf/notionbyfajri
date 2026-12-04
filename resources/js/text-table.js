import ColorTable from './color-table';

const SIZES = { Kecil: '12px', Normal: '', Besar: '18px', 'Sangat besar': '24px' };
const TEXT_COLORS = ['', '#d64545', '#c98a0c', '#2f9e5b', '#2f7fd6', '#8e5bd0', '#8a8a8a'];

const style = document.createElement('style');
style.textContent = `
.ftable-panel .ftable-teks { width: 26px; height: 26px; padding: 0; font-weight: 700; }
.ftable-panel.teks { max-width: 520px; }
.ftable-sep { width: 1px; margin: 0 4px; background: rgba(128,128,128,.4); }
`;
document.head.append(style);

export default class TextTable extends ColorTable {
    constructor(args) {
        super(args);
        this.data.cellStyles = this.data.content.map((row, r) =>
            row.map((_, c) => ({ ...args.data.cellStyles?.[r]?.[c] })));
    }

    render() {
        const wrapper = super.render();
        this.bar.prepend(this.button('Teks', () => {
            this.open = this.open === 'Teks' ? null : 'Teks';
            this.drawPanel();
        }));
        return wrapper;
    }

    drawPanel() {
        this.panel.classList.toggle('teks', this.open === 'Teks');
        if (this.open !== 'Teks') return super.drawPanel();

        this.bar.childNodes.forEach((b) => b.classList.toggle('aktif', b.textContent === this.open));

        const line = () => Object.assign(document.createElement('span'), { className: 'ftable-line' });
        const sep = () => Object.assign(document.createElement('span'), { className: 'ftable-sep' });
        const targets = ['Kolom', 'Baris', 'Sel'].map((name) => {
            const button = this.button(name, () => {
                this.target = name;
                this.drawPanel();
            });
            button.classList.toggle('aktif', this.target === name);
            return button;
        });

        // tombol nyala/mati, mengikuti keadaan sel yang sedang aktif
        const toggle = (label, key, title) => {
            const button = this.change(label, () => this.setStyle(key, !this.data.cellStyles[this.row][this.col][key]));
            button.title = title;
            return button;
        };
        const option = (label, key, value) => this.change(label, () => this.setStyle(key, value));

        const colors = TEXT_COLORS.map((color) => {
            const button = option('A', 'color', color);
            button.className = 'ftable-teks';
            button.style.color = color;
            button.title = color ? 'Warna teks' : 'Warna teks bawaan';
            return button;
        });

        this.panel.replaceChildren(
            ...targets, line(),
            toggle('B', 'bold', 'Tebal'), toggle('I', 'italic', 'Miring'),
            toggle('U', 'underline', 'Garis bawah'), toggle('S', 'strike', 'Coret'), sep(),
            ...Object.entries(SIZES).map(([label, value]) => option(label, 'size', value)), line(),
            option('Kiri', 'align', ''), option('Tengah', 'align', 'center'), option('Kanan', 'align', 'right'), sep(),
            option('Atas', 'valign', ''), option('Tengah ↕', 'valign', 'middle'), option('Bawah', 'valign', 'bottom'), line(),
            ...colors,
        );
    }

    setStyle(key, value) {
        this.data.cellStyles.forEach((row, r) => row.forEach((cell, c) => {
            const kena = this.target === 'Sel' ? r === this.row && c === this.col
                : this.target === 'Baris' ? r === this.row
                    : c === this.col;
            if (kena) cell[key] = value;
        }));
    }

    draw() {
        super.draw();
        // saat pertama kali, super() belum menyiapkan cellStyles
        if (!this.data.cellStyles) return;

        this.scroll.querySelectorAll('tr').forEach((tr, r) => {
            [...tr.cells].forEach((td, c) => {
                const s = this.data.cellStyles[r][c];
                const text = td.firstChild.style;
                if (s.bold) text.fontWeight = '700';
                if (s.italic) text.fontStyle = 'italic';
                text.textDecoration = [s.underline && 'underline', s.strike && 'line-through'].filter(Boolean).join(' ');
                text.fontSize = s.size || '';
                text.textAlign = s.align || '';
                text.color = s.color || '';
                td.style.verticalAlign = s.valign || '';
            });
        });
    }

    addRow() {
        super.addRow();
        this.data.cellStyles.splice(this.row + 1, 0, this.data.widths.map(() => ({})));
    }

    addColumn() {
        super.addColumn();
        this.data.cellStyles.forEach((row) => row.splice(this.col + 1, 0, {}));
    }

    removeRow() {
        const at = this.row;
        const before = this.data.content.length;
        super.removeRow();
        if (this.data.content.length < before) this.data.cellStyles.splice(at, 1);
    }

    removeColumn() {
        const at = this.col;
        const before = this.data.widths.length;
        super.removeColumn();
        if (this.data.widths.length < before) this.data.cellStyles.forEach((row) => row.splice(at, 1));
    }

    moveColumn(step) {
        const from = this.col;
        super.moveColumn(step);
        const to = this.col;
        this.data.cellStyles.forEach((row) => ([row[from], row[to]] = [row[to], row[from]]));
    }
}