// Store interactivity: cart, drawers, shop filters, price slider, checkout, kit builder.
// Pages render on the server (Blade); Alpine adds behaviour on top.
import Alpine from "alpinejs";

// ---------- Shared data from the page ----------

/** Store products for the cart and kit builder, and shop settings. Set in layouts/store.blade.php. */
function pageData() {
  const element = document.getElementById("store-data");
  if (!element) return { products: [], whatsapp: "" };
  try {
    return JSON.parse(element.textContent);
  } catch {
    return { products: [], whatsapp: "" };
  }
}

const data = pageData();
const bySlug = new Map(data.products.map((product) => [product.slug, product]));

export function formatPrice(value) {
  return `₹${Math.round(value).toLocaleString("en-IN")}`;
}

export function whatsappUrl(message) {
  return `https://wa.me/${data.whatsapp}?text=${encodeURIComponent(message)}`;
}

const WA_RULE = "━━━━━━━━━━━━━━━";
const waBold = (title) => {
  if (title.includes("*")) return title;
  const match = title.match(/^(\S+)\s+(.+)$/u);
  return match && !/[A-Za-z0-9]/.test(match[1]) ? `${match[1]} *${match[2]}*` : `*${title}*`;
};

/**
 * A formatted WhatsApp message to the shop, laid out like App\Support\WaMessage on the server:
 * heading, greeting, intro, sections, fill-in lines, closing lines, page link.
 * sections: [["🛒 Items", ["2 × Camera: ₹2,900", ...]], ["👤 Customer", { Name: "Ravi", Phone: "98..." }]]
 */
export function waMessage({ icon, title, intro, sections = [], fill = [], fillTitle = "📝 My details", lines = [], link = null }) {
  const shop = data.shop || "LookOn by Krishna Enterprises";
  const parts = [`${icon} *${title.toUpperCase()}*\n${WA_RULE}`, `Hello ${shop} 👋${intro ? `\n${intro}` : ""}`];
  for (const [heading, rows] of sections) {
    const body = (Array.isArray(rows) ? rows.map((row) => [null, row]) : Object.entries(rows))
      .filter(([, value]) => value !== null && value !== undefined && String(value).trim() !== "")
      .map(([label, value]) => [label, String(value).trim().replace(/\s*\n\s*/g, ", ")])
      .map(([label, value]) => (label === null ? `• ${value}` : `▸ ${label}: ${value}`));
    if (body.length) parts.push(`${waBold(heading)}\n${body.join("\n")}`);
  }
  if (fill.length) parts.push(`${waBold(fillTitle)}\n${fill.map((label) => `▸ ${label}: `).join("\n")}`);
  parts.push(...lines.filter(Boolean));
  parts.push(`${WA_RULE}\n${[link && `🔗 ${link}`, `_Sent from the ${shop} website_`].filter(Boolean).join("\n")}`);
  return parts.join("\n\n");
}

window.formatPrice = formatPrice;
window.whatsappUrl = whatsappUrl;

// ---------- Cart ----------

const STORAGE_KEY = "krishna-cart-v1";
/** The most of one product per order. Checkout rejects more, so the cart never holds more. */
const MAX_QTY = 99;
const clampQty = (qty) => Math.min(MAX_QTY, Math.floor(qty));

function readSaved() {
  try {
    const saved = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? "[]");
    if (!Array.isArray(saved)) return [];
    // Saved data can be old or edited by hand, so keep only well-formed lines.
    return saved
      .filter((line) => typeof line?.slug === "string" && Number.isFinite(line?.qty) && line.qty >= 1)
      .map((line) => ({ slug: line.slug, qty: clampQty(line.qty) }));
  } catch {
    return [];
  }
}

/** Lines whose product was removed, hidden or sold out are left out. */
function detailLines(lines) {
  return lines.flatMap((line) => {
    const product = bySlug.get(line.slug);
    return product && product.inStock ? [{ product, qty: line.qty, total: product.price * line.qty }] : [];
  });
}

Alpine.store("cart", {
  MAX_QTY,
  lines: [],
  open: false,

  init() {
    this.lines = readSaved();
    // Keeps several open tabs in step.
    window.addEventListener("storage", (event) => {
      if (event.key === STORAGE_KEY) this.lines = readSaved();
    });
  },
  save() {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(this.lines));
    } catch {
      // Storage can be blocked in private mode; the cart still works this visit.
    }
  },

  get items() {
    return detailLines(this.lines);
  },
  get count() {
    return this.items.reduce((sum, line) => sum + line.qty, 0);
  },
  get subtotal() {
    return this.items.reduce((sum, line) => sum + line.total, 0);
  },

  add(slug, qty = 1, open = true) {
    const line = this.lines.find((item) => item.slug === slug);
    if (line) line.qty = clampQty(line.qty + qty);
    else this.lines.push({ slug, qty: clampQty(qty) });
    this.save();
    if (open) this.open = true;
  },
  addMany(items) {
    items.forEach((item) => this.add(item.slug, item.qty, false));
    this.open = true;
  },
  setQty(slug, qty) {
    qty = clampQty(qty);
    this.lines =
      qty <= 0
        ? this.lines.filter((line) => line.slug !== slug)
        : this.lines.map((line) => (line.slug === slug ? { ...line, qty } : line));
    this.save();
  },
  clear() {
    this.lines = [];
    this.save();
  },
});

// ---------- Dialog drawers (cart, mobile menu) ----------

/** Opens or closes the <dialog> it sits on to match getOpen(), and reports closes (Esc, backdrop) back. */
Alpine.data("drawer", (getOpen, setOpen) => ({
  init() {
    this.$watch(getOpen, (open) => this.sync(open));
    this.sync(getOpen());
    this.$el.addEventListener("close", () => setOpen(false));
    // A click on the backdrop lands on the dialog itself.
    this.$el.addEventListener("click", (event) => {
      if (event.target === this.$el) setOpen(false);
    });
  },
  sync(open) {
    if (open && !this.$el.open) this.$el.showModal();
    if (!open && this.$el.open) this.$el.close();
  },
}));

// ---------- Product page ----------

// template: the formatted message from the server, with __QTY__ and __TOTAL__ for the live values.
Alpine.data("buyBox", (slug, price, template) => ({
  qty: 1,
  get message() {
    return template.replace("__QTY__", String(this.qty)).replace("__TOTAL__", formatPrice(price * this.qty));
  },
  addToCart() {
    Alpine.store("cart").add(slug, this.qty);
  },
}));

Alpine.data("gallery", () => ({ active: 0 }));

Alpine.data("videoTile", () => ({
  playing: false,
  play() {
    this.$refs.video.play();
  },
}));

// ---------- Shop filters and price slider ----------

const SLIDER_STEPS = 1000;
const BARS = 24;

/** Round to a step that suits the price, so the slider lands on ₹1,250 rather than ₹1,247. */
function stepOf(price) {
  return price < 100 ? 5 : price < 500 ? 10 : price < 2000 ? 50 : price < 10000 ? 100 : 500;
}
function niceRound(price) {
  const step = stepOf(price);
  return Math.round(price / step) * step;
}

/** A whole rupee amount from the URL, or null when absent or invalid. */
function readPrice(value) {
  const price = Number(value);
  return value && Number.isInteger(price) && price > 0 ? price : null;
}

/**
 * The shop page. Every product card is already on the page; this shows, hides and orders them.
 * Filters live in the URL so they can be shared, and survive back and refresh.
 */
Alpine.data("shopBrowser", (products) => ({
  products,
  q: "",
  category: "",
  brand: "",
  type: "",
  connection: "",
  sort: "featured",
  min: null,
  max: null,

  init() {
    this.readUrl();
    window.addEventListener("popstate", () => this.readUrl());
  },
  readUrl() {
    const params = new URLSearchParams(window.location.search);
    this.q = params.get("q") ?? "";
    this.category = params.get("category") ?? "";
    this.brand = params.get("brand") ?? "";
    this.type = params.get("type") ?? "";
    this.connection = params.get("connection") ?? "";
    this.sort = params.get("sort") ?? "featured";
    this.min = readPrice(params.get("min"));
    this.max = readPrice(params.get("max"));
  },
  setParams(changes) {
    const next = new URLSearchParams(window.location.search);
    for (const [key, value] of Object.entries(changes)) {
      if (key === "min" || key === "max") this[key] = value || null;
      else this[key] = value || (key === "sort" ? "featured" : "");
      const inUrl = key === "sort" && value === "featured" ? "" : value;
      if (inUrl) next.set(key, inUrl);
      else next.delete(key);
    }
    const query = next.toString();
    window.history.replaceState(null, "", query ? `/shop?${query}` : "/shop");
  },
  pickCategory(slug) {
    this.setParams({ category: slug, brand: "", type: "", connection: "", min: null, max: null });
  },
  clearAll() {
    this.setParams({ q: "", category: "", brand: "", type: "", connection: "", min: null, max: null });
  },
  get hasFilters() {
    return Boolean(this.q || this.category || this.brand || this.type || this.connection || this.min || this.max);
  },

  inCategory(product) {
    return !this.category || product.category === this.category;
  },
  get results() {
    const words = this.q.toLowerCase().split(/\s+/).filter(Boolean);
    const matched = this.products.filter((product) => {
      const text = `${product.name} ${product.brand} ${product.summary} ${product.category}`.toLowerCase();
      return (
        words.every((word) => text.includes(word)) &&
        this.inCategory(product) &&
        (!this.brand || product.brand === this.brand) &&
        (!this.type || product.cameraType === this.type) &&
        (!this.connection || product.connection === this.connection) &&
        (this.min === null || product.price >= this.min) &&
        (this.max === null || product.price <= this.max)
      );
    });
    if (this.sort === "low") return [...matched].sort((a, b) => a.price - b.price);
    if (this.sort === "high") return [...matched].sort((a, b) => b.price - a.price);
    if (this.sort === "name") return [...matched].sort((a, b) => a.name.localeCompare(b.name));
    return matched;
  },
  /** Position of each shown product, by slug, for the CSS `order` of its card. */
  get ranks() {
    return new Map(this.results.map((product, index) => [product.slug, index]));
  },
  shown(slug) {
    return this.ranks.has(slug);
  },
  rank(slug) {
    return this.ranks.get(slug) ?? 0;
  },
  brandActive(name) {
    return this.products.some((product) => product.brand === name && this.inCategory(product));
  },

  // --- Price slider. Prices run from ₹20 to several thousand, most at the low end, so the
  // slider is logarithmic: cheap items get room and dear ones stay reachable.
  get scopePrices() {
    return this.products.filter((product) => this.inCategory(product)).map((product) => product.price);
  },
  get low() {
    return Math.max(1, Math.min(...this.scopePrices));
  },
  get high() {
    return Math.max(...this.scopePrices);
  },
  get showSlider() {
    return this.scopePrices.length >= 2 && this.low < this.high;
  },
  toPos(price) {
    const a = Math.log(this.low);
    const b = Math.log(this.high);
    return Math.round(((Math.log(Math.min(this.high, Math.max(this.low, price))) - a) / (b - a)) * SLIDER_STEPS);
  },
  fromPos(pos) {
    if (pos <= 0) return this.low;
    if (pos >= SLIDER_STEPS) return this.high;
    const a = Math.log(this.low);
    const b = Math.log(this.high);
    return this.clampPrice(niceRound(Math.exp(a + (pos / SLIDER_STEPS) * (b - a))));
  },
  clampPrice(price) {
    return Math.min(this.high, Math.max(this.low, price));
  },
  get from() {
    return this.min === null ? this.low : this.clampPrice(this.min);
  },
  get to() {
    return this.max === null ? this.high : this.clampPrice(this.max);
  },
  get fromPosition() {
    return this.toPos(this.from);
  },
  get toPosition() {
    return this.toPos(this.to);
  },
  get bars() {
    const counts = Array.from({ length: BARS }, () => 0);
    for (const price of this.scopePrices) {
      counts[Math.min(BARS - 1, Math.floor((this.toPos(price) / SLIDER_STEPS) * BARS))] += 1;
    }
    const most = Math.max(...counts, 1);
    return counts.map((count, index) => {
      const start = (index / BARS) * SLIDER_STEPS;
      const end = ((index + 1) / BARS) * SLIDER_STEPS;
      return {
        index,
        height: count ? `${Math.max(12, (count / most) * 100)}%` : "0",
        inside: end > this.fromPosition && start < this.toPosition,
      };
    });
  },
  get priceSummary() {
    return this.min === null && this.max === null
      ? "Any price"
      : `${formatPrice(this.from)} to ${formatPrice(this.to)}`;
  },
  // A limit at the very end of the range means "no limit", which keeps the URL clean.
  asMin(price) {
    return price <= this.low ? null : price;
  },
  asMax(price) {
    return price >= this.high ? null : price;
  },
  /** A move always changes the price by at least one step, even where rounding would not. */
  priceAt(pos, oldPos, oldPrice) {
    let price = this.fromPos(pos);
    if (pos > oldPos && price <= oldPrice) price = niceRound(oldPrice + stepOf(oldPrice));
    if (pos < oldPos && price >= oldPrice) price = niceRound(oldPrice - stepOf(oldPrice));
    return this.clampPrice(price);
  },
  slideMin(event) {
    const pos = Math.min(Number(event.target.value), this.toPosition);
    this.setParams({ min: this.asMin(Math.min(this.to, this.priceAt(pos, this.fromPosition, this.from))) });
    event.target.value = this.fromPosition;
  },
  slideMax(event) {
    const pos = Math.max(Number(event.target.value), this.fromPosition);
    this.setParams({ max: this.asMax(Math.max(this.from, this.priceAt(pos, this.toPosition, this.to))) });
    event.target.value = this.toPosition;
  },
  typePrice(which, raw) {
    const typed = Number(String(raw).replace(/[₹,\s]/g, ""));
    if (!String(raw).trim() || !Number.isFinite(typed) || typed <= 0) {
      this.setParams(which === "min" ? { min: null } : { max: null });
      return;
    }
    const price = this.clampPrice(Math.round(typed));
    // A min above the max (or the reverse) swaps them rather than showing nothing.
    if (which === "min" && price > this.to) this.setParams({ min: this.asMin(this.to), max: this.asMax(price) });
    else if (which === "max" && price < this.from) this.setParams({ min: this.asMin(price), max: this.asMax(this.from) });
    else this.setParams(which === "min" ? { min: this.asMin(price) } : { max: this.asMax(price) });
  },
}));

// ---------- Kit builder ----------

const KIT_CAMERAS = {
  HD: { outdoor: "eyesera-2-4mp-hd-bullet-camera", indoor: "dynexa-indoor-hd-dome-camera" },
  IP: { outdoor: "eyesera-5mp-ip-bullet-camera", indoor: "eyesera-5mp-ip-dome-camera" },
};
const SMPS_4 = "dynexa-cctv-smps-4ch";
const SMPS_8 = "dynexa-8-channel-cctv-power-supply-box";
const POE_4 = "eyesera-4-plus-2-port-poe-switch";
const POE_8 = "eyesera-8-plus-2-port-poe-switch";
const DC_CABLE = "dynexa-dc-power-connection-cable";
const JUNCTION_BOX = "cctv-junction-box";
const MAX_CAMERAS = 16;

/** Covers `total` cameras with 8-channel units, plus a 4-channel unit where that is enough. */
function splitChannels(total, large, small) {
  let eights = Math.floor(total / 8);
  const rest = total % 8;
  let fours = 0;
  if (rest > 4) eights += 1;
  else if (rest > 0) fours = 1;
  return [...(eights ? [{ slug: large, qty: eights }] : []), ...(fours ? [{ slug: small, qty: fours }] : [])];
}

function buildKit(outdoor, indoor, quality) {
  const total = outdoor + indoor;
  if (total === 0) return [];
  const lines = [];
  if (outdoor) lines.push({ slug: KIT_CAMERAS[quality].outdoor, qty: outdoor });
  if (indoor) lines.push({ slug: KIT_CAMERAS[quality].indoor, qty: indoor });
  if (quality === "HD") {
    lines.push(...splitChannels(total, SMPS_8, SMPS_4));
    lines.push({ slug: DC_CABLE, qty: total });
  } else {
    lines.push(...splitChannels(total, POE_8, POE_4));
  }
  if (outdoor) lines.push({ slug: JUNCTION_BOX, qty: outdoor });
  return lines;
}

Alpine.data("kitBuilder", () => ({
  MAX_CAMERAS,
  outdoor: 2,
  indoor: 2,
  quality: "HD",
  get total() {
    return this.outdoor + this.indoor;
  },
  get lines() {
    return buildKit(this.outdoor, this.indoor, this.quality);
  },
  /** Parts that are hidden or out of stock drop out; a note says so. */
  get items() {
    return detailLines(this.lines);
  },
  get missingParts() {
    return this.lines.length - this.items.length;
  },
  get subtotal() {
    return this.items.reduce((sum, line) => sum + line.total, 0);
  },
  setOutdoor(next) {
    this.outdoor = Math.min(Math.max(0, next), MAX_CAMERAS - this.indoor);
  },
  setIndoor(next) {
    this.indoor = Math.min(Math.max(0, next), MAX_CAMERAS - this.outdoor);
  },
  get quoteUrl() {
    return whatsappUrl(
      waMessage({
        icon: "🎥",
        title: "CCTV kit quote",
        intro: "I built a CCTV kit on your website. Please send the *full quotation*.",
        sections: [
          ["📹 My setup", {
            Cameras: `${this.total} (${this.outdoor} outdoor, ${this.indoor} indoor)`,
            Type: this.quality === "HD" ? "HD (analog)" : this.quality,
          }],
          ["🛒 Kit parts", this.items.map((line) => `${line.qty} × ${line.product.name}: ${formatPrice(line.total)}`)],
          ["💰 Estimate", { "Parts total": `*${formatPrice(this.subtotal)}*` }],
        ],
        fill: ["Name", "Area / address", "Place (Home / Shop / Office)", "Recording days needed"],
        lines: ["🧰 Please also quote the *recorder, hard disk, wiring and installation*."],
        link: `${data.base}/kit-builder`,
      }),
    );
  },
  addKit() {
    Alpine.store("cart").addMany(this.items.map((line) => ({ slug: line.product.slug, qty: line.qty })));
  },
}));

// ---------- Enquiry form (services and contact) ----------

Alpine.data("enquiryForm", (firstTopic) => ({
  topic: firstTopic,
  name: "",
  area: "",
  details: "",
  send() {
    const message = waMessage({
      icon: "📨",
      title: this.topic,
      intro: `I need help with *${this.topic}*.`,
      sections: [
        ["👤 My details", { Name: this.name, Area: this.area }],
        ["📝 Details", this.details.trim() ? [this.details.trim()] : []],
      ],
      lines: ["Please call or message me back. 🙏"],
      link: window.location.origin + window.location.pathname,
    });
    window.open(whatsappUrl(message), "_blank", "noreferrer");
  },
}));

// Services page "Book a Service or Site Visit": the services list follows the chosen category,
// and the request opens WhatsApp ready to send.
Alpine.data("serviceBooking", (options, firstCategory) => ({
  options,
  category: firstCategory,
  tried: false,
  service: options[firstCategory].services[0],
  name: "",
  phone: "",
  date: "",
  init() {
    // Buttons elsewhere on the page can pick the category: $dispatch('book-service', 'mobile').
    window.addEventListener("book-service", (event) => this.pick(event.detail));
  },
  pick(category) {
    if (!this.options[category]) return;
    this.category = category;
    this.service = this.options[category].services[0];
  },
  get phoneOk() {
    return /^[6-9]\d{9}$/.test(this.phone.replace(/\D/g, "").replace(/^91(?=\d{10}$)/, ""));
  },
  send() {
    this.tried = true;
    if (!this.phoneOk) return;
    const date = this.date
      ? new Date(`${this.date}T00:00`).toLocaleDateString("en-IN", { weekday: "short", day: "numeric", month: "short", year: "numeric" })
      : "";
    const message = waMessage({
      icon: "🛠️",
      title: "Service booking",
      intro: `I want to book *${this.service}*.`,
      sections: [
        ["🔧 Service", { Category: this.options[this.category].label, Service: this.service, "Preferred date": date }],
        ["👤 My details", { Name: this.name, Mobile: this.phone }],
      ],
      fill: ["Area / address", "Problem / requirement", "Preferred time"],
      fillTitle: "📝 More details",
      link: `${data.base}/services`,
    });
    window.open(whatsappUrl(message), "_blank", "noreferrer");
  },
}));

// Dealer registration: the step bar follows what is filled in, category cards switch their volume
// box on and off, and document boxes accept drag & drop. The server checks everything again.
// Dealer panel price list: search as you type and a live total of the quantities entered.
// prices: { slug: dealer price } for products that can be ordered. The server works the total out again.
Alpine.data("dealerOrder", (prices, initialQty, initialSearch) => ({
  qty: { ...initialQty },
  q: initialSearch || "",
  method: document.querySelector('input[name="method"]:checked')?.value || "pickup",
  empty: false,

  lines() {
    return Object.entries(this.qty)
      .map(([slug, qty]) => [slug, Math.max(0, Math.floor(Number(qty) || 0))])
      .filter(([slug, qty]) => qty > 0 && slug in prices);
  },
  get count() {
    return this.lines().length;
  },
  get units() {
    return this.lines().reduce((sum, [, qty]) => sum + qty, 0);
  },
  get total() {
    return this.lines().reduce((sum, [slug, qty]) => sum + prices[slug] * qty, 0);
  },
  money(value) {
    return "₹" + value.toLocaleString("en-IN");
  },

  hit(text) {
    const words = this.q.toLowerCase().trim().split(/\s+/).filter(Boolean);
    return words.every((word) => text.includes(word));
  },
  matches(row) {
    return this.hit(row.dataset.search);
  },
  groupVisible(section) {
    return [...section.querySelectorAll("tr[data-search]")].some((row) => this.hit(row.dataset.search));
  },
  get noMatches() {
    return this.q.trim() !== "" && ![...this.$root.querySelectorAll("tr[data-search]")].some((row) => this.hit(row.dataset.search));
  },
}));

Alpine.data("dealerForm", (initial) => ({
  ...initial,
  files: { gst_doc: "", shop_photo: "" },
  fileErrors: { gst_doc: "", shop_photo: "" },
  categoryError: "",
  submitting: false,
  init() {
    // Coming back with the Back button must not leave the button stuck on "Sending…".
    window.addEventListener("pageshow", () => (this.submitting = false));
  },
  get mobileOk() {
    return /^[6-9]\d{9}$/.test(this.mobile.replace(/\D/g, "").replace(/^(91|0)(?=\d{10}$)/, ""));
  },
  get detailsDone() {
    return (
      this.cats.length > 0 &&
      [this.business_name, this.owner_name, this.business_type, this.email, this.city, this.address].every((value) => String(value).trim() !== "") &&
      this.mobileOk
    );
  },
  get step() {
    if (!this.detailsDone) return 1;
    return this.terms ? 3 : 2;
  },
  pickFile(field, input, accept) {
    const file = input.files[0];
    this.files[field] = "";
    // No file (picker cancelled, or the input was just cleared): keep any message about the last try.
    if (!file) return;
    this.fileErrors[field] = "";
    const ext = file.name.split(".").pop().toLowerCase();
    if (!accept.includes(ext)) {
      this.fileErrors[field] = `Use a ${accept.map((x) => x.toUpperCase()).join(", ")} file.`;
    } else if (file.size > 5 * 1024 * 1024) {
      this.fileErrors[field] = "The file must be 5 MB or smaller.";
    }
    if (this.fileErrors[field]) {
      input.value = "";
      return;
    }
    this.files[field] = file.name;
  },
  dropFile(field, event, accept) {
    const input = this.$refs[field];
    if (!event.dataTransfer.files.length) return;
    input.files = event.dataTransfer.files;
    this.pickFile(field, input, accept);
  },
  clearFile(field) {
    this.$refs[field].value = "";
    this.files[field] = "";
  },
  submit(event) {
    this.categoryError = this.cats.length ? "" : "Choose at least one category you want to deal in.";
    if (this.categoryError) {
      event.preventDefault();
      this.$refs.categories.scrollIntoView({ behavior: "smooth", block: "center" });
      return;
    }
    if (this.submitting) {
      event.preventDefault();
      return;
    }
    this.submitting = true;
  },
}));

// ---------- Checkout ----------

Alpine.data("checkoutForm", (methods, orderUrl, customer = {}) => ({
  methods,
  method: methods[0].id,
  name: customer.name ?? "",
  phone: customer.phone ?? "",
  // Only complain about the number once the customer has left the field or pressed send.
  phoneChecked: false,
  address: "",
  note: "",
  sentUrl: null,
  orderNo: null,
  error: null,
  saving: false,

  /** The cart split by who sells each item. */
  get groups() {
    const groups = new Map();
    for (const line of Alpine.store("cart").items) {
      const seller = line.product.seller;
      const group = groups.get(seller) ?? { seller, lines: [], units: 0, total: 0 };
      group.lines.push(line);
      group.units += line.qty;
      group.total += line.total;
      groups.set(seller, group);
    }
    return [...groups.values()];
  },
  get needsAddress() {
    return this.method !== "pickup";
  },
  get digits() {
    return this.phone.replace(/\D/g, "").replace(/^(91|0)(?=\d{10}$)/, "");
  },
  get phoneValid() {
    return /^[6-9]\d{9}$/.test(this.digits);
  },
  get phoneInvalid() {
    return this.phoneChecked && this.phone.length > 0 && !this.phoneValid;
  },
  buildMessage(savedOrderNo) {
    const cart = Alpine.store("cart");
    const units = cart.items.reduce((sum, line) => sum + line.qty, 0);
    return waMessage({
      icon: "🛒",
      title: savedOrderNo ? `New order ${savedOrderNo}` : "New order",
      intro: "I placed an order on your website. Please confirm *stock, final price and delivery*.",
      sections: [
        ["🛒 Items", cart.items.map((line) => `${line.qty} × ${line.product.name}: ${formatPrice(line.total)}`)],
        ["💰 Bill", {
          Products: `${cart.items.length} (${units} pcs)`,
          Subtotal: `*${formatPrice(cart.subtotal)}*`,
        }],
        ["👤 Customer", {
          Name: this.name.trim(),
          Mobile: `+91 ${this.digits}`,
          Method: this.methods.find((item) => item.id === this.method)?.title,
          Address: this.needsAddress ? this.address.trim() : "",
        }],
        ["📝 Note", this.note.trim() ? [this.note.trim()] : []],
      ],
      lines: ["💳 I will pay after you confirm."],
      link: savedOrderNo
        ? `${data.base}/track?${new URLSearchParams({ order: savedOrderNo, phone: this.digits })}`
        : null,
    });
  },
  async submit() {
    this.phoneChecked = true;
    if (!this.phoneValid || this.saving) return;
    this.error = null;
    this.saving = true;

    // Browsers only allow a new tab during the click itself, so open it now and point it at
    // WhatsApp once the order is saved.
    const tab = window.open("", "_blank");
    if (tab) tab.opener = null;

    const cart = Alpine.store("cart");
    let result;
    try {
      const response = await fetch(orderUrl, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
        },
        body: JSON.stringify({
          name: this.name,
          phone: this.phone,
          method: this.method,
          address: this.address,
          note: this.note,
          lines: cart.items.map((line) => ({ slug: line.product.slug, qty: line.qty })),
        }),
      });
      result = await response.json();
      // An expired page (Laravel's 419) or a server error has no ok field.
      if (typeof result?.ok !== "boolean") {
        result = { ok: false, error: "This page has expired. Please refresh it and try again." };
      }
    } catch {
      result = { ok: false, error: "Network problem.", unsaved: true };
    }
    this.saving = false;

    if (!result.ok && !result.unsaved) {
      tab?.close();
      this.error = result.error;
      return;
    }

    // If the database is down the order still reaches the shop on WhatsApp, just without a number.
    const savedOrderNo = result.ok ? result.orderNo : null;
    const url = whatsappUrl(this.buildMessage(savedOrderNo));
    if (tab) tab.location.href = url;
    if (savedOrderNo) cart.clear();
    this.orderNo = savedOrderNo;
    this.sentUrl = url;
  },
}));

// ---------- Admin ----------

/** Shows previews of photos picked in a file input. */
Alpine.data("photoPicker", () => ({
  previews: [],
  pick(event) {
    this.previews.forEach((url) => URL.revokeObjectURL(url));
    this.previews = Array.from(event.target.files ?? []).map((file) => URL.createObjectURL(file));
  },
}));

// ---------- Admin: invoice maker ----------

/** Paise → "₹1,450.50". */
function formatMoney(paise) {
  const sign = paise < 0 ? "-" : "";
  const value = Math.abs(paise) / 100;
  return `${sign}₹${value.toLocaleString("en-IN", { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

/** Rupees typed as "₹1,450.50" → paise, or 0. */
function toPaise(text) {
  const value = Number(String(text ?? "").replace(/[₹,\s]/g, ""));
  return Number.isFinite(value) && value > 0 ? Math.round(value * 100) : 0;
}

/** Whole rupees in Indian words (lakh, crore), like app/helpers.php amount_in_words. */
function rupeesInWords(paise) {
  const ones = ["", "One", "Two", "Three", "Four", "Five", "Six", "Seven", "Eight", "Nine", "Ten", "Eleven", "Twelve",
    "Thirteen", "Fourteen", "Fifteen", "Sixteen", "Seventeen", "Eighteen", "Nineteen"];
  const tens = ["", "", "Twenty", "Thirty", "Forty", "Fifty", "Sixty", "Seventy", "Eighty", "Ninety"];
  const under100 = (n) => (n < 20 ? ones[n] : `${tens[Math.floor(n / 10)]} ${ones[n % 10]}`.trim());
  const under1000 = (n) => `${n >= 100 ? `${ones[Math.floor(n / 100)]} Hundred ` : ""}${under100(n % 100)}`.trim();
  const words = (n) => {
    if (n === 0) return "Zero";
    const parts = [];
    for (const [size, name] of [[10000000, "Crore"], [100000, "Lakh"], [1000, "Thousand"]]) {
      if (n >= size) {
        const count = Math.floor(n / size);
        parts.push(`${size === 10000000 ? words(count) : under100(count)} ${name}`);
        n %= size;
      }
    }
    if (n > 0) parts.push(under1000(n));
    return parts.join(" ");
  };
  const rupees = Math.floor(Math.abs(paise) / 100);
  const rest = Math.abs(paise) % 100;
  return `${words(rupees)} ${rupees === 1 ? "Rupee" : "Rupees"}${rest ? ` and ${words(rest)} Paise` : ""} Only`;
}

let invoiceRowKey = 0;

/**
 * The invoice form. Totals follow app/Services/InvoiceMath.php exactly, so the preview matches
 * what is saved; the server still does the sums itself.
 */
Alpine.data("invoiceForm", (config) => ({
  items: config.items.map((item) => ({ ...item, key: ++invoiceRowKey })),
  inclusive: config.inclusive,
  placeOfSupply: config.placeOfSupply,
  products: config.products,
  customers: config.customers,
  received: config.received,
  previous: config.previous,
  showShip: config.showShip,
  pending: false,

  get sameState() {
    return this.placeOfSupply === config.shopState;
  },
  line(item) {
    const rate = Number(item.gst_rate) || 0;
    const qty = Number(String(item.qty).replace(/,/g, "")) || 0;
    const gross = Math.round(toPaise(item.price) * qty);
    const taxable = this.inclusive ? Math.round((gross * 100) / (100 + rate)) : gross;
    const half = Math.round((taxable * rate) / 200);
    const igst = Math.round((taxable * rate) / 100);
    return this.sameState
      ? { rate, gross: this.inclusive ? gross : taxable + half * 2, taxable, cgst: half, sgst: half, igst: 0 }
      : { rate, gross: this.inclusive ? gross : taxable + igst, taxable, cgst: 0, sgst: 0, igst };
  },
  get totals() {
    const sum = { taxable: 0, cgst: 0, sgst: 0, igst: 0 };
    const byRate = new Map();
    for (const item of this.items) {
      if (!String(item.description ?? "").trim()) continue;
      const line = this.line(item);
      const group = byRate.get(line.rate) ?? { rate: line.rate, taxable: 0, cgst: 0, sgst: 0, igst: 0 };
      for (const key of ["taxable", "cgst", "sgst", "igst"]) {
        sum[key] += line[key];
        group[key] += line[key];
      }
      byRate.set(line.rate, group);
    }
    const exact = sum.taxable + sum.cgst + sum.sgst + sum.igst;
    const total = Math.round(exact / 100) * 100;
    return { ...sum, total, roundOff: total - exact, rates: [...byRate.values()].sort((a, b) => a.rate - b.rate) };
  },
  get balance() {
    return Math.max(0, this.totals.total - toPaise(this.received));
  },
  get words() {
    return this.totals.total > 0 ? rupeesInWords(this.totals.total) : "";
  },
  money(paise) {
    return formatMoney(paise);
  },

  addItem() {
    this.items.push({ key: ++invoiceRowKey, description: "", serial_no: "", hsn: "", qty: "1", unit: "Nos", price: "", gst_rate: "18" });
  },
  removeItem(index) {
    this.items.splice(index, 1);
  },
  /** A product picked from the list fills its rate, HSN and GST (rate only when empty). */
  fillProduct(item) {
    const product = this.products.find((p) => p.name === item.description);
    if (!product) return;
    if (!item.price) item.price = product.price;
    if (product.hsn) item.hsn = product.hsn;
    item.gst_rate = product.gst_rate;
  },
  /** A repeat customer's details fill the empty fields. */
  fillCustomer(name) {
    const customer = this.customers.find((c) => c.bill_name.toLowerCase() === name.trim().toLowerCase());
    if (!customer) return;
    const fill = (ref, value) => {
      if (value && !this.$refs[ref].value) this.$refs[ref].value = value;
    };
    fill("billPhone", customer.bill_phone);
    fill("billAddress", customer.bill_address);
    fill("billGstin", customer.bill_gstin);
    if (customer.bill_gstin) this.gstinState(customer.bill_gstin);
  },
  /** A GSTIN starts with the state code, which is then the place of supply. */
  gstinState(value) {
    const code = String(value).trim().slice(0, 2);
    if (/^\d{2}$/.test(code) && String(value).trim().length === 15) this.placeOfSupply = code;
  },
}));

window.Alpine = Alpine;
Alpine.start();
