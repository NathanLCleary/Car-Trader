"use strict";

const apiMode = new URLSearchParams(location.search).get("storage") === "api";
const storageKey = "car-trader.inventory.v1";
const price = new Intl.NumberFormat("en-IE", { style: "currency", currency: "EUR" });
const km = new Intl.NumberFormat("en-IE");
const filters = document.querySelector("#filters");
const status = document.querySelector("#status");
const inventory = document.querySelector("#inventory");
const template = document.querySelector("#vehicle-card");
const dialog = document.querySelector("#vehicle-dialog");
const editor = document.querySelector("#vehicle");
const editorStatus = document.querySelector("#editor-status");
const add = document.querySelector("#add");
const fields = ["make", "model", "year", "color", "mileage", "litre", "cond", "seller", "price"];
let cars = [];
let editingId;

async function request(path, options) {
    const response = await fetch(path, options);
    if (response.status === 204) return null;
    const result = await response.json();
    if (!response.ok) throw new Error(result.error || "Could not load the inventory.");
    return result;
}

function saveLocal(next) {
    localStorage.setItem(storageKey, JSON.stringify(next));
    cars = next;
}

async function load() {
    if (apiMode) {
        document.querySelector("#mode-label").textContent = "Sample inventory · Local PHP and SQLite database";
        cars = await request("api/cars");
    } else {
        try {
            const stored = JSON.parse(localStorage.getItem(storageKey));
            if (Array.isArray(stored)) {
                cars = stored;
                return;
            }
        } catch {
            // Fall back to the sample inventory.
        }
        cars = await request("vehicles.json");
    }
}

function refreshYears() {
    const year = filters.elements.year;
    const selected = year.value;
    const years = [...new Set(cars.map(car => car.year))].sort((a, b) => b - a);
    year.replaceChildren(new Option("All years", ""), ...years.map(value => new Option(value, value)));
    if (years.some(value => String(value) === selected)) year.value = selected;
}

function render() {
    const query = filters.elements.search.value.toLocaleLowerCase().trim();
    const year = filters.elements.year.value;
    const sort = filters.elements.sort.value;
    const matches = cars.filter(car =>
        (!year || Number(year) === car.year) &&
        `${car.make} ${car.model} ${car.color}`.toLocaleLowerCase().includes(query)
    );
    matches.sort((a, b) => sort === "recent" ? b.year - a.year : a[sort] - b[sort]);
    status.textContent = matches.length ? `${matches.length} of ${cars.length} vehicles` : "No vehicles match this view.";
    inventory.replaceChildren(...matches.map(car => {
        const row = template.content.cloneNode(true);
        const title = `${car.make} ${car.model}`;
        row.querySelector(".model").textContent = title;
        row.querySelector(".meta").textContent = `${car.year} · ${car.color} · ${km.format(car.mileage)} km · ${car.litre} L · ${car.cond} · ${car.seller}`;
        row.querySelector(".price").textContent = price.format(car.price);
        row.querySelector(".edit").addEventListener("click", () => showEditor(car));
        row.querySelector(".remove").addEventListener("click", () => removeCar(car));
        return row;
    }));
}

function showEditor(car) {
    editor.reset();
    editingId = car?.id;
    editorStatus.textContent = "";
    document.querySelector("#editor-title").textContent = car ? "Edit vehicle" : "Add vehicle";
    if (car) fields.forEach(name => { editor.elements[name].value = car[name]; });
    dialog.showModal();
}

async function removeCar(car) {
    if (!confirm(`Remove ${car.make} ${car.model} from this inventory?`)) return;
    try {
        if (apiMode) {
            await request(`api/cars/${car.id}`, { method: "DELETE" });
            cars = await request("api/cars");
        } else {
            saveLocal(cars.filter(entry => entry.id !== car.id));
        }
        refreshYears();
        render();
        add.focus();
    } catch (error) {
        status.textContent = error.message;
    }
}

editor.addEventListener("submit", async event => {
    event.preventDefault();
    const car = Object.fromEntries(new FormData(editor));
    for (const field of ["make", "model", "color"]) {
        car[field] = car[field].trim();
        if (!car[field]) {
            editorStatus.textContent = "Enter a make, model, and colour.";
            return;
        }
    }
    for (const field of ["year", "mileage", "litre", "price"]) car[field] = Number(car[field]);
    const submit = editor.querySelector("button[type=submit]");
    submit.disabled = true;
    try {
        if (apiMode) {
            await request(editingId ? `api/cars/${editingId}` : "api/cars", {
                method: editingId ? "PUT" : "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(car)
            });
            cars = await request("api/cars");
        } else if (editingId) {
            saveLocal(cars.map(entry => entry.id === editingId ? { ...car, id: editingId } : entry));
        } else {
            saveLocal([...cars, { ...car, id: crypto.randomUUID() }]);
        }
        dialog.close();
        refreshYears();
        render();
        add.focus();
    } catch (error) {
        editorStatus.textContent = error.message;
    } finally {
        submit.disabled = false;
    }
});

filters.addEventListener("input", render);
filters.addEventListener("submit", event => event.preventDefault());
add.addEventListener("click", () => showEditor());
document.querySelector("#cancel").addEventListener("click", () => dialog.close());
load().then(() => {
    refreshYears();
    render();
    add.disabled = false;
}).catch(error => {
    status.textContent = `Inventory unavailable. ${error.message}`;
});
