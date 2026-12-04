const COLORS = {
    "": "transparent",
    red: "rgba(220, 53, 69, .28)",
    yellow: "rgba(255, 193, 7, .30)",
    green: "rgba(40, 167, 69, .28)",
    blue: "rgba(0, 123, 255, .28)",
    purple: "rgba(111, 66, 193, .28)",

    orange: "rgba(253, 126, 20, .28)",
    pink: "rgba(232, 62, 140, .28)",
    cyan: "rgba(23, 162, 184, .28)",
    brown: "rgba(121, 85, 72, .28)",
    gray: "rgba(108, 117, 125, .28)",

    lime: "rgba(173, 255, 47, .28)",
    navy: "rgba(25, 42, 86, .28)",
    coral: "rgba(255, 99, 71, .28)",
    turquoise: "rgba(64, 224, 208, .28)",
    lavender: "rgba(186, 85, 211, .28)",
};

const CSS = `
.ftable { padding: 4px 0; }
.ftable-bar { display: flex; gap: 4px; min-height: 28px; margin-bottom: 4px; font-size: 12px; visibility: hidden; }
.ftable:focus-within .ftable-bar { visibility: visible; }
.ftable-bar button, .ftable-panel button { padding: 3px 10px; border: 1px solid rgba(128,128,128,.4); border-radius: 6px; cursor: pointer; }
.ftable-bar button.aktif { border-color: #d99a1e; }
.ftable-panel { display: flex; flex-wrap: wrap; gap: 6px; max-width: 260px; margin-bottom: 8px; font-size: 12px; }
.ftable-panel:empty, .ftable:not(:focus-within) .ftable-panel { display: none; }
.ftable-panel .ftable-dot { width: 22px; height: 22px; padding: 0; border-radius: 50%; }
.ftable-scroll { overflow-x: auto; }
.ftable table { table-layout: fixed; border-collapse: collapse; font-size: 14px; }
.ftable td { vertical-align: top; border: 1px solid rgba(128,128,128,.35); }
.ftable td > div { min-height: 36px; padding: 7px 10px; outline: none; overflow-wrap: anywhere; }
.ftable td:focus-within { box-shadow: inset 0 0 0 2px #d99a1e; }
.ftable tr.ftable-head { font-weight: 600; }
`;

if (!document.getElementById("ftable-style")) {
    const style = document.createElement("style");
    style.id = "ftable-style";
    style.textContent = CSS;
    document.head.append(style);
}

export default class ColorTable {
    static get toolbox() {
        return {
            title: "Tabel Warna",
            icon: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 5h18v14H3zM3 10h18M10 5v14"/></svg>',
        };
    }

    static get enableLineBreaks() {
        return true;
    }

    static get sanitize() {
        return {
            content: {
                br: true,
                div: {},
                b: {},
                i: {},
                u: {},
                mark: true,
                code: true,
                a: { href: true },
            },
        };
    }

    constructor({ data, block }) {
        this.block = block;

        const content =
            data.content && data.content.length
                ? data.content
                : [
                      ["", "", ""],
                      ["", "", ""],
                      ["", "", ""],
                  ];
        const cols = Math.max(...content.map((row) => row.length));
        const fill = (fn) => Array.from({ length: cols }, (_, i) => fn(i));

        this.data = {
            withHeadings: data.withHeadings ?? true,
            content: content.map((row) => fill((i) => row[i] ?? "")),
            widths: fill((i) => data.widths?.[i] ?? 150),
            colors: fill((i) => data.colors?.[i] ?? ""),
        };
        this.row = 0;
        this.col = 0;
        this.open = null;
    }

    render() {
        const wrapper = document.createElement("div");
        wrapper.className = "ftable";

        this.bar = document.createElement("div");
        this.bar.className = "ftable-bar";
        this.panel = document.createElement("div");
        this.panel.className = "ftable-panel";

        ["Warna", "Kolom", "Baris"].forEach((name) => {
            const button = this.button(name, () => {
                this.open = this.open === name ? null : name;
                this.drawPanel();
            });
            this.bar.append(button);
        });

        this.scroll = document.createElement("div");
        this.scroll.className = "ftable-scroll";

        // supaya Enter, Backspace, dan paste tidak diambil alih editor
        this.scroll.addEventListener("keydown", (e) => e.stopPropagation());
        this.scroll.addEventListener("paste", (e) => {
            e.preventDefault();
            e.stopPropagation();
            document.execCommand(
                "insertText",
                false,
                e.clipboardData.getData("text/plain"),
            );
        });

        wrapper.append(this.bar, this.panel, this.scroll);
        this.draw();

        return wrapper;
    }

    button(label, action) {
        const button = document.createElement("button");
        button.type = "button";
        button.textContent = label;
        // sel tetap aktif saat tombol diklik
        button.addEventListener("mousedown", (e) => e.preventDefault());
        button.addEventListener("click", action);
        return button;
    }

    // tombol yang mengubah tabel
    change(label, action) {
        return this.button(label, () => {
            this.sync();
            action();
            this.draw();
            this.scroll
                .querySelectorAll("tr")
                [this.row]?.cells[this.col]?.firstChild.focus();
            this.block.dispatchChange();
        });
    }

    drawPanel() {
        this.bar.childNodes.forEach((b) =>
            b.classList.toggle("aktif", b.textContent === this.open),
        );

        let items = [];
        if (this.open === "Warna") {
            items = Object.entries(COLORS).map(([key, value]) => {
                const dot = this.change("", () => {
                    this.data.colors[this.col] = key;
                });
                dot.className = "ftable-dot";
                dot.dataset.color = key;
                dot.title = key || "tanpa warna";
                dot.style.background = value;
                return dot;
            });
        } else if (this.open === "Kolom") {
            items = [
                this.change("Tambah", () => this.addColumn()),
                this.change("Hapus", () => this.removeColumn()),
                this.change("← Geser", () => this.moveColumn(-1)),
                this.change("Geser →", () => this.moveColumn(1)),
                this.change("Lebarkan", () => this.resize(40)),
                this.change("Sempitkan", () => this.resize(-40)),
            ];
        } else if (this.open === "Baris") {
            items = [
                this.change("Tambah", () => this.addRow()),
                this.change("Hapus", () => this.removeRow()),
            ];
        }
        this.panel.replaceChildren(...items);
    }

    draw() {
        const table = document.createElement("table");
        table.style.width = `${this.data.widths.reduce((a, b) => a + b, 0)}px`;

        const group = document.createElement("colgroup");
        this.data.widths.forEach((width) => {
            const col = document.createElement("col");
            col.style.width = `${width}px`;
            group.append(col);
        });
        table.append(group);

        this.data.content.forEach((row, r) => {
            const tr = table.insertRow();
            if (r === 0 && this.data.withHeadings) tr.className = "ftable-head";

            row.forEach((html, c) => {
                const td = tr.insertCell();
                td.style.background =
                    COLORS[this.data.colors[c]] || "transparent";

                const cell = document.createElement("div");
                cell.contentEditable = "true";
                cell.innerHTML = html;
                cell.addEventListener("focus", () => {
                    this.row = r;
                    this.col = c;
                });
                td.append(cell);
            });
        });

        this.scroll.replaceChildren(table);
    }

    sync() {
        this.data.content = [...this.scroll.querySelectorAll("tr")].map((tr) =>
            [...tr.querySelectorAll("td > div")].map((cell) => cell.innerHTML),
        );
    }

    resize(step) {
        this.data.widths[this.col] = Math.max(
            70,
            this.data.widths[this.col] + step,
        );
    }

    moveColumn(step) {
        const from = this.col;
        const to = from + step;
        if (to < 0 || to >= this.data.widths.length) return;

        const swap = (list) =>
            ([list[from], list[to]] = [list[to], list[from]]);
        this.data.content.forEach(swap);
        swap(this.data.widths);
        swap(this.data.colors);
        this.col = to;
    }

    addColumn() {
        const at = this.col + 1;
        this.data.content.forEach((row) => row.splice(at, 0, ""));
        this.data.widths.splice(at, 0, 150);
        this.data.colors.splice(at, 0, "");
    }

    addRow() {
        this.data.content.splice(
            this.row + 1,
            0,
            this.data.widths.map(() => ""),
        );
    }

    removeColumn() {
        if (this.data.widths.length === 1 || !confirm("Hapus kolom ini?"))
            return;
        this.data.content.forEach((row) => row.splice(this.col, 1));
        this.data.widths.splice(this.col, 1);
        this.data.colors.splice(this.col, 1);
        this.col = 0;
    }

    removeRow() {
        if (this.data.content.length === 1 || !confirm("Hapus baris ini?"))
            return;
        this.data.content.splice(this.row, 1);
        this.row = 0;
    }

    save() {
        this.sync();
        return this.data;
    }
}
