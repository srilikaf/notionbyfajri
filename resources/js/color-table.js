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
.ftable { padding: 8px 0; }
.ftable-bar { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-bottom: 8px; font-size: 12px; }
.ftable-bar button { padding: 3px 8px; border: 1px solid #777; border-radius: 4px; cursor: pointer; }
.ftable-bar .ftable-dot { width: 20px; height: 20px; padding: 0; border-radius: 50%; }
.ftable-scroll { overflow-x: auto; }
.ftable table { table-layout: fixed; border-collapse: collapse; font-size: 14px; }
.ftable td { vertical-align: top; border: 1px solid #777; }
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
    }

    render() {
        const wrapper = document.createElement("div");
        wrapper.className = "ftable";

        const bar = document.createElement("div");
        bar.className = "ftable-bar";

        Object.entries(COLORS).forEach(([key, value]) => {
            const dot = this.button(
                "",
                `Warna kolom: ${key || "tanpa warna"}`,
                () => {
                    this.data.colors[this.col] = key;
                },
            );
            dot.className = "ftable-dot";
            dot.dataset.color = key;
            dot.style.background = value;
            bar.append(dot);
        });

        bar.append(
            this.button("← Geser", "Geser kolom ke kiri", () =>
                this.moveColumn(-1),
            ),
            this.button("Geser →", "Geser kolom ke kanan", () =>
                this.moveColumn(1),
            ),
            this.button("Lebarkan", "Lebarkan kolom", () => this.resize(40)),
            this.button("Sempitkan", "Sempitkan kolom", () => this.resize(-40)),
            this.button("+ Kolom", "Tambah kolom", () => this.addColumn()),
            this.button("+ Baris", "Tambah baris", () => this.addRow()),
            this.button("− Kolom", "Hapus kolom", () => this.removeColumn()),
            this.button("− Baris", "Hapus baris", () => this.removeRow()),
        );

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

        wrapper.append(bar, this.scroll);
        this.draw();

        return wrapper;
    }

    button(label, title, action) {
        const button = document.createElement("button");
        button.type = "button";
        button.textContent = label;
        button.title = title;
        button.addEventListener("mousedown", (e) => e.preventDefault());
        button.addEventListener("click", () => {
            this.sync();
            action();
            this.draw();
            this.block.dispatchChange();
        });
        return button;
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
