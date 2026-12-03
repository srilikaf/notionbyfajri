import EditorJS from "@editorjs/editorjs";
import Header from "@editorjs/header";
import List from "@editorjs/list";
import ImageTool from "@editorjs/image";
import Quote from "@editorjs/quote";
import CodeTool from "@editorjs/code";
import ColorTable from "./color-table";

const root = document.getElementById("page-editor");

if (root) {
    const icon = document.getElementById("page-icon");
    const title = document.getElementById("page-title");
    const status = document.getElementById("save-status");
    const token = document.querySelector('meta[name="csrf-token"]').content;

    const parseContent = (raw) => {
        if (!raw) return { blocks: [] };
        try {
            const data = JSON.parse(raw);
            if (Array.isArray(data.blocks)) return data;
        } catch (e) {}

        return {
            blocks: raw
                .split("\n")
                .filter(Boolean)
                .map((line) => ({
                    type: "paragraph",
                    data: {
                        text: line.replace(/&/g, "&amp;").replace(/</g, "&lt;"),
                    },
                })),
        };
    };

    const uploadImage = async (file) => {
        const form = new FormData();
        form.append("image", file);

        const response = await fetch(`${root.dataset.url}/image`, {
            method: "POST",
            headers: { Accept: "application/json", "X-CSRF-TOKEN": token },
            body: form,
        });

        if (!response.ok) {
            alert("Upload gagal. Pastikan file berupa gambar, maksimal 2 MB.");
            return { success: 0 };
        }

        return response.json();
    };

    let timer;
    let version = 0;
    let savedVersion = 0;
    let queue = Promise.resolve();

    const save = async () => {
        const current = version;
        try {
            const content = JSON.stringify(await editor.save());
            const response = await fetch(root.dataset.url, {
                method: "PUT",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": token,
                },
                body: JSON.stringify({
                    icon: icon.value,
                    title: title.value,
                    content,
                }),
            });
            if (!response.ok) throw new Error(response.status);
            savedVersion = current;
            status.textContent =
                current === version ? "Tersimpan" : "Menyimpan...";
        } catch (e) {
            status.textContent = "Gagal menyimpan";
        }
    };

    const scheduleSave = () => {
        version++;
        status.textContent = "Menyimpan...";
        clearTimeout(timer);
        timer = setTimeout(() => (queue = queue.then(save)), 800);
    };

    const editor = new EditorJS({
        holder: "editor",
        placeholder: "Ketik / untuk memilih blok...",
        data: parseContent(document.getElementById("page-content").value),
        tools: {
            header: {
                class: Header,
                inlineToolbar: true,
                config: { levels: [1, 2, 3], defaultLevel: 2 },
            },
            list: { class: List, inlineToolbar: true },
            image: {
                class: ImageTool,
                config: { uploader: { uploadByFile: uploadImage } },
            },
            quote: { class: Quote, inlineToolbar: true },
            code: CodeTool,
            table: { class: ColorTable, inlineToolbar: true },
        },
        onChange: scheduleSave,
    });

    icon.addEventListener("input", scheduleSave);
    title.addEventListener("input", scheduleSave);

    window.addEventListener("beforeunload", (e) => {
        if (version !== savedVersion) e.preventDefault();
    });
}
