/**
 * Official Ebonyi State INEC Geographic Cascade:
 * 13 LGAs -> 171 Registration Areas (Wards) -> 2,946 Official INEC Polling Units (lazy-loaded per LGA ~3KB gzipped).
 * Always clickable: picking any ward first auto-selects its LGA and immediately loads its exact official Polling Units.
 */
(function (global) {
    const WARDS_BY_LGA = {
    "Abakaliki": [
        "Abakpa",
        "Amachi (Ndebo)",
        "Amachi (Ndegu)",
        "Amagu / Enyigba",
        "Amagu Unuhu",
        "Azuiyi Udene",
        "Azuiyiokwu Layout",
        "Azumini/Azugwu",
        "Edda",
        "Izzi Unuhu",
        "Ndiagu",
        "Okpoitumo Ndebor",
        "Okpoitumo Ndiegu",
        "Timber Shed"
    ],
    "Afikpo North": [
        "Amata-Akpoha",
        "Amogu Akpoha",
        "Ezeke Amasiri",
        "Ibii/Oziza Afikpo",
        "Itim Afikpo",
        "Nkpoghoro Afikpo",
        "Ohaisu Afikpo A",
        "Ohaisu Afikpo B",
        "Poperi Amasiri",
        "Ugwuegu Afikpo",
        "Uwana Afikpo 1",
        "Uwana Afikpo II"
    ],
    "Afikpo South (Edda)": [
        "Amaeke Ekoli",
        "Amaigbo",
        "Amangwu",
        "Amiri Ekoli",
        "Amoso",
        "Ebunwana",
        "Ndioke Ekoli",
        "Nguzu",
        "Ogbu",
        "Oso",
        "Owutu"
    ],
    "Ebonyi": [
        "Abakpa",
        "Abofia",
        "Agalegu",
        "Echiaba",
        "Egwudinagu",
        "Enyibichiri I",
        "Enyibichiri II",
        "Kpirikpiri",
        "Mbeke",
        "Ndiagu",
        "Ndiebor",
        "Onuenyim",
        "Urban New Layout"
    ],
    "Ezza North": [
        "Amuda / Amawula",
        "Ekka",
        "Inyere",
        "Ndiaguazuumuoghara",
        "Nkomoro",
        "Ogboji",
        "Okposi Umuoghara",
        "Omege Umuezeokoha",
        "Oriuzor",
        "Oshiegbe Umuezeokoha",
        "Umuezeoka"
    ],
    "Ezza South": [
        "Amaezekwe",
        "Amagu/Nsokkara",
        "Amana",
        "Ameka",
        "Amudo/Okoffia",
        "Amuzu",
        "Echara",
        "Ezzama",
        "Ikwuator/Idembia",
        "Onueke Urban",
        "Umunwagu / Idembia"
    ],
    "Ikwo": [
        "Ama Inyima",
        "Echialike",
        "Eka Awoke",
        "Ekpanwudele",
        "Ekpelu",
        "Enyibichiri",
        "Etam",
        "Igbudu I",
        "Igbudu II",
        "Inyimagu I",
        "Inyimagu II",
        "Ndiagu Amagu I",
        "Ndiagu Amagu II",
        "Ndiagu Echara I",
        "Ndiagu Echara II",
        "Ndufu Alike",
        "Ndufu Amagu I",
        "Ndufu Amagu II",
        "Ndufu Echara",
        "Noye Alike"
    ],
    "Ishielu": [
        "Agba",
        "Amaezu",
        "Azuinyaba \"a\"",
        "Azuinyaba \"b\"",
        "Ezillo I",
        "Ezillo II",
        "Ezzagu I",
        "Ezzagu II",
        "Iyonu",
        "Nkalagu",
        "Nkalaha",
        "Ntezi",
        "Obeagu",
        "Ohofia",
        "Okpoto",
        "Umuhuali"
    ],
    "Ivo": [
        "Akaeze Ukwu",
        "Amaeze Ishiagu",
        "Amagu",
        "Amonye",
        "Ihenta Ogidi",
        "Iyioji Akaeze",
        "Ndiokoro Ukwu",
        "Ngwogwo",
        "Obinagu",
        "Okue",
        "Umobo"
    ],
    "Izzi": [
        "Agbaja Anyanwuigwe",
        "Agbaja Mgbo",
        "Agbaja Offia Onwe",
        "Ezza Inyimagu Igbuhu",
        "Ezza Inyimagu Ndiagu",
        "Ezza Inyimaguigweledoha",
        "Ezza Inyimaguiziogo",
        "Igbeagu III",
        "Igbeagu Ndi Ettah",
        "Igbeagu Nduogbu",
        "Mgbalaukwu Inyimagu I",
        "Mgbalaukwu Inyimagu II",
        "Ndieze Inyimagu II Ndiabor Ishiagu",
        "Ndieze Inyimagu Mgbabeluzor"
    ],
    "Ohaozara": [
        "Amaechi Okposi",
        "Ene- Naezeraku",
        "Mgbom Okposi",
        "Obiozara",
        "Okposi Achara",
        "Okposi Okwu",
        "Ugbogologo Ugwulangwu",
        "Uhuotaru Ugwulangwu",
        "Umuchima",
        "Umunaga",
        "Umuobuna"
    ],
    "Ohaukwu": [
        "Effium I",
        "Effium II",
        "Ezzamgbo",
        "Ishi Ngbo I",
        "Ishi Ngbo II",
        "Ngbo",
        "Okposhi I",
        "Okposhi II",
        "Umu Ogudu Akpu I",
        "Umu Ogudu Akpu II",
        "Umu Ogudu Oshia",
        "Umuagara / Amechi",
        "Wigbeke I",
        "Wigbeke II",
        "Wigbeke III"
    ],
    "Onicha": [
        "Abaomege",
        "Agbabor-Isu",
        "Amanator-Isu",
        "Ebia Oshiri",
        "Enuagu-Onicha",
        "Isi-Onicha",
        "Isinkwo-Ukawu",
        "Obeagu-Isu",
        "Oguduokwo Oshiri",
        "Okuzu-Ukawu",
        "Ugwu-Oshiri",
        "Umudomi-Onicha"
    ],
    "Diaspora": [
        "Lagos / South-West Nigeria",
        "Abuja (FCT) / Northern Nigeria",
        "Enugu / Anambra / South-East",
        "Port Harcourt / South-South",
        "United Kingdom / Europe",
        "United States / Canada",
        "Other International Location"
    ]
};
    const SLUGS_BY_LGA = {
    "Abakaliki": "abakaliki",
    "Afikpo North": "afikpo-north",
    "Afikpo South (Edda)": "afikpo-south-edda",
    "Ebonyi": "ebonyi",
    "Ezza North": "ezza-north",
    "Ezza South": "ezza-south",
    "Ikwo": "ikwo",
    "Ishielu": "ishielu",
    "Ivo": "ivo",
    "Izzi": "izzi",
    "Ohaozara": "ohaozara",
    "Ohaukwu": "ohaukwu",
    "Onicha": "onicha"
};
    const PU_CACHE = {};
    const PU_PROMISES = {};

    function resolveLgaKey(raw) {
        const val = String(raw || "").trim();
        if (!val) return "";
        if (WARDS_BY_LGA[val]) return val;
        const lower = val.toLowerCase();
        if (lower.startsWith("afikpo south") || lower.includes("edda")) return "Afikpo South (Edda)";
        if (lower.startsWith("onicha")) return "Onicha";
        if (lower.includes("diaspora") || lower.includes("outside")) return "Diaspora";
        for (const k of Object.keys(WARDS_BY_LGA)) {
            if (k.toLowerCase() === lower) return k;
        }
        return "";
    }

    function selectMatchingLgaOption(lgaEl, lgaKey) {
        if (!lgaEl || !lgaKey) return;
        for (const opt of Array.from(lgaEl.options)) {
            if (resolveLgaKey(opt.value) === lgaKey) {
                lgaEl.value = opt.value;
                return;
            }
        }
    }

    function fetchLgaPollingUnits(lgaKey) {
        const slug = SLUGS_BY_LGA[lgaKey];
        if (!slug) return Promise.resolve({});
        if (PU_CACHE[slug]) return Promise.resolve(PU_CACHE[slug]);
        if (PU_PROMISES[slug]) return PU_PROMISES[slug];

        PU_PROMISES[slug] = fetch(`/data/pu/${slug}.json?v=1`, { headers: { Accept: "application/json" } })
            .then((r) => (r.ok ? r.json() : {}))
            .then((data) => {
                PU_CACHE[slug] = data && typeof data === "object" ? data : {};
                return PU_CACHE[slug];
            })
            .catch(() => ({}));

        return PU_PROMISES[slug];
    }

    function resetPollingUnits(puEl, puOtherEl, placeholderText) {
        if (!puEl) return;
        puEl.disabled = false;
        puEl.removeAttribute("disabled");
        puEl.innerHTML = "";
        const ph = document.createElement("option");
        ph.value = "";
        ph.textContent = placeholderText || "Select Ward first (2,946 Official PUs)";
        puEl.appendChild(ph);
        const otherOpt = document.createElement("option");
        otherOpt.value = "__OTHER__";
        otherOpt.textContent = "Other / Type Polling Unit...";
        puEl.appendChild(otherOpt);
        if (puOtherEl) {
            puOtherEl.value = "";
            puOtherEl.classList.add("hidden");
        }
    }

    async function populatePollingUnitsForLgas(lgaKeys, puEl, puOtherEl, placeholderText) {
        if (!puEl) return;
        const validKeys = (lgaKeys || []).filter((k) => Boolean(SLUGS_BY_LGA[k]));
        if (!validKeys.length) {
            resetPollingUnits(puEl, puOtherEl, placeholderText);
            return;
        }

        const reqId = (puEl.__puReqId = (puEl.__puReqId || 0) + 1);
        puEl.disabled = false;
        puEl.removeAttribute("disabled");
        puEl.innerHTML = "";
        const loadingOpt = document.createElement("option");
        loadingOpt.value = "";
        loadingOpt.textContent = "Loading official Polling Units...";
        puEl.appendChild(loadingOpt);

        const datasets = await Promise.all(validKeys.map(async (k) => ({ lga: k, data: await fetchLgaPollingUnits(k) })));
        if (puEl.__puReqId !== reqId) return; // stale async response guard

        let totalCount = 0;
        const frag = document.createDocumentFragment();
        datasets.forEach(({ lga, data }) => {
            Object.entries(data || {}).forEach(([wardName, list]) => {
                if (!Array.isArray(list) || !list.length) return;
                const grp = document.createElement("optgroup");
                grp.label = validKeys.length > 1
                    ? `${lga} — ${wardName} (${list.length} PUs)`
                    : `${wardName} Ward (${list.length} PUs)`;
                list.forEach((pu) => {
                    const opt = document.createElement("option");
                    const label = `PU ${pu.n} — ${pu.name} (${pu.c})`;
                    opt.value = label;
                    opt.textContent = label;
                    opt.dataset.lga = lga;
                    opt.dataset.ward = wardName;
                    opt.dataset.puCode = pu.c || "";
                    grp.appendChild(opt);
                    totalCount++;
                });
                frag.appendChild(grp);
            });
        });

        puEl.innerHTML = "";
        const ph = document.createElement("option");
        ph.value = "";
        ph.textContent = totalCount
            ? `Select Official Polling Unit (${totalCount} PUs available)`
            : (placeholderText || "Select Polling Unit");
        puEl.appendChild(ph);
        puEl.appendChild(frag);

        const otherOpt = document.createElement("option");
        otherOpt.value = "__OTHER__";
        otherOpt.textContent = "Other / Type Polling Unit...";
        puEl.appendChild(otherOpt);

        if (puOtherEl) {
            puOtherEl.value = "";
            puOtherEl.classList.add("hidden");
        }
    }

    async function populatePollingUnits(lgaKey, wardName, puEl, puOtherEl, placeholderText, allowedLgas) {
        if (!puEl) return;
        if (!lgaKey || !SLUGS_BY_LGA[lgaKey]) {
            const allowedKeys = Array.isArray(allowedLgas) && allowedLgas.length > 0
                ? allowedLgas.map(resolveLgaKey).filter((k) => Boolean(SLUGS_BY_LGA[k]))
                : [];
            if (allowedKeys.length > 0 && allowedKeys.length <= 3) {
                return populatePollingUnitsForLgas(allowedKeys, puEl, puOtherEl, placeholderText);
            }
            resetPollingUnits(puEl, puOtherEl, lgaKey === "Diaspora" ? "Polling Unit (Optional for Diaspora)" : placeholderText);
            return;
        }

        // If LGA is chosen but Ward is not yet chosen, immediately load ALL PUs in this LGA grouped by Ward!
        if (!wardName || wardName === "__OTHER__") {
            return populatePollingUnitsForLgas([lgaKey], puEl, puOtherEl, placeholderText);
        }

        const reqId = (puEl.__puReqId = (puEl.__puReqId || 0) + 1);
        puEl.innerHTML = "";
        const loadingOpt = document.createElement("option");
        loadingOpt.value = "";
        loadingOpt.textContent = "Loading official Polling Units...";
        puEl.appendChild(loadingOpt);

        const lgaData = await fetchLgaPollingUnits(lgaKey);
        if (puEl.__puReqId !== reqId) return; // stale async response guard

        const list = Array.isArray(lgaData[wardName]) ? lgaData[wardName] : [];

        puEl.innerHTML = "";
        const ph = document.createElement("option");
        ph.value = "";
        ph.textContent = list.length
            ? `Select Polling Unit (${list.length} Official PUs)`
            : "Select Polling Unit";
        puEl.appendChild(ph);

        list.forEach((pu) => {
            const opt = document.createElement("option");
            const label = `PU ${pu.n} — ${pu.name} (${pu.c})`;
            opt.value = label;
            opt.textContent = label;
            opt.dataset.lga = lgaKey;
            opt.dataset.ward = wardName;
            opt.dataset.puCode = pu.c || "";
            puEl.appendChild(opt);
        });

        const otherOpt = document.createElement("option");
        otherOpt.value = "__OTHER__";
        otherOpt.textContent = "Other / Type Polling Unit...";
        puEl.appendChild(otherOpt);

        if (puOtherEl) {
            puOtherEl.value = "";
            puOtherEl.classList.add("hidden");
        }
    }

    function populateWards(lgaEl, wardEl, otherEl, preserveWard, allowedLgas) {
        if (!lgaEl || !wardEl) return;
        const key = resolveLgaKey(lgaEl.value);
        wardEl.disabled = false;
        wardEl.removeAttribute("disabled");
        wardEl.innerHTML = "";

        const allowedKeys = Array.isArray(allowedLgas) && allowedLgas.length > 0
            ? allowedLgas.map(resolveLgaKey).filter(Boolean)
            : Object.keys(WARDS_BY_LGA);
        const totalWardCount = allowedKeys.reduce((acc, k) => acc + (k === "Diaspora" ? 0 : (WARDS_BY_LGA[k] || []).length), 0);

        const placeholder = document.createElement("option");
        placeholder.value = "";
        placeholder.textContent = key
            ? `Select Ward in ${key}`
            : `Select Ward / Community (All ${totalWardCount} Wards)`;
        wardEl.appendChild(placeholder);

        if (key && WARDS_BY_LGA[key]) {
            WARDS_BY_LGA[key].forEach((wardName) => {
                const opt = document.createElement("option");
                opt.value = wardName;
                opt.textContent = wardName;
                opt.dataset.lga = key;
                wardEl.appendChild(opt);
            });
            // Pre-warm LGA polling units JSON in the background (~3KB gzipped)
            fetchLgaPollingUnits(key);
        } else {
            allowedKeys.forEach((lgaName) => {
                if (!WARDS_BY_LGA[lgaName]) return;
                const group = document.createElement("optgroup");
                group.label = lgaName === "Diaspora"
                    ? "Diaspora / Outside Ebonyi"
                    : `${lgaName} LGA (${WARDS_BY_LGA[lgaName].length} Wards)`;
                WARDS_BY_LGA[lgaName].forEach((wardName) => {
                    const opt = document.createElement("option");
                    opt.value = wardName;
                    opt.textContent = wardName;
                    opt.dataset.lga = lgaName;
                    group.appendChild(opt);
                });
                wardEl.appendChild(group);
            });
        }

        const otherOpt = document.createElement("option");
        otherOpt.value = "__OTHER__";
        otherOpt.textContent = "Other / Type Community...";
        wardEl.appendChild(otherOpt);

        if (preserveWard) {
            wardEl.value = preserveWard;
        }

        if (otherEl && wardEl.value !== "__OTHER__") {
            otherEl.value = "";
            otherEl.classList.add("hidden");
            otherEl.required = false;
        }
    }

    global.EBONYI_WARDS_BY_LGA = WARDS_BY_LGA;
    global.EBONYI_TOTAL_POLLING_UNITS = 2946;

    global.bindEbonyiLocationCascade = function (cfg) {
        const lgaEl = document.getElementById(cfg.lgaId);
        const wardEl = document.getElementById(cfg.wardId);
        const otherEl = cfg.wardOtherId ? document.getElementById(cfg.wardOtherId) : null;
        const puEl = cfg.puId ? document.getElementById(cfg.puId) : null;
        const puOtherEl = cfg.puOtherId ? document.getElementById(cfg.puOtherId) : null;
        if (!lgaEl || !wardEl) return;

        // Reuse existing bound state on re-bind (e.g. switching Ohanivo <-> Ebonyi Gov) so listeners never stack!
        if (!lgaEl.__ebonyiCascadeState) {
            const state = {
                allowedLgas: cfg.allowedLgas || null,
                puPlaceholder: cfg.puPlaceholder || "",
            };
            lgaEl.__ebonyiCascadeState = state;

            lgaEl.addEventListener("change", () => {
                populateWards(lgaEl, wardEl, otherEl, "", state.allowedLgas);
                if (puEl) {
                    const activeLga = resolveLgaKey(lgaEl.value);
                    populatePollingUnits(activeLga, "", puEl, puOtherEl, state.puPlaceholder, state.allowedLgas);
                }
            });

            wardEl.addEventListener("change", () => {
                const selectedOpt = wardEl.options[wardEl.selectedIndex];
                const optLga = selectedOpt && selectedOpt.dataset ? selectedOpt.dataset.lga : "";
                let activeLgaKey = resolveLgaKey(lgaEl.value);
                if (optLga && !activeLgaKey) {
                    const chosenWard = wardEl.value;
                    selectMatchingLgaOption(lgaEl, optLga);
                    activeLgaKey = optLga;
                    populateWards(lgaEl, wardEl, otherEl, chosenWard, state.allowedLgas);
                }

                if (otherEl) {
                    if (wardEl.value === "__OTHER__") {
                        otherEl.classList.remove("hidden");
                        if (wardEl.required) otherEl.required = true;
                        otherEl.focus();
                    } else {
                        otherEl.classList.add("hidden");
                        otherEl.required = false;
                        otherEl.value = "";
                    }
                }

                if (puEl) {
                    populatePollingUnits(activeLgaKey, wardEl.value, puEl, puOtherEl, state.puPlaceholder, state.allowedLgas);
                }
            });

            if (puEl) {
                puEl.addEventListener("change", () => {
                    const selOpt = puEl.options[puEl.selectedIndex];
                    const optLga = selOpt && selOpt.dataset ? selOpt.dataset.lga : "";
                    const optWard = selOpt && selOpt.dataset ? selOpt.dataset.ward : "";
                    if (optLga && !resolveLgaKey(lgaEl.value)) {
                        selectMatchingLgaOption(lgaEl, optLga);
                        populateWards(lgaEl, wardEl, otherEl, optWard || "", state.allowedLgas);
                    } else if (optWard && wardEl.value !== optWard) {
                        const match = Array.from(wardEl.options).find((o) => o.value === optWard);
                        if (match) wardEl.value = optWard;
                    }

                    if (puOtherEl) {
                        if (puEl.value === "__OTHER__") {
                            puOtherEl.classList.remove("hidden");
                            if (puEl.required) puOtherEl.required = true;
                            puOtherEl.focus();
                        } else {
                            puOtherEl.classList.add("hidden");
                            puOtherEl.required = false;
                            puOtherEl.value = "";
                        }
                    }
                });
            }
        } else {
            lgaEl.__ebonyiCascadeState.allowedLgas = cfg.allowedLgas || null;
            lgaEl.__ebonyiCascadeState.puPlaceholder = cfg.puPlaceholder || "";
        }

        const curState = lgaEl.__ebonyiCascadeState;
        populateWards(lgaEl, wardEl, otherEl, "", curState.allowedLgas);
        if (puEl) {
            const initLga = resolveLgaKey(lgaEl.value);
            populatePollingUnits(initLga, wardEl.value || "", puEl, puOtherEl, curState.puPlaceholder, curState.allowedLgas);
        }
    };

    // Backwards-compatible wrapper
    global.bindEbonyiWardDropdown = function (lgaSelectId, wardSelectId, otherInputId) {
        global.bindEbonyiLocationCascade({
            lgaId: lgaSelectId,
            wardId: wardSelectId,
            wardOtherId: otherInputId,
        });
    };

    global.getSelectedWardValue = function (wardSelectId, otherInputId) {
        const wardEl = document.getElementById(wardSelectId);
        const otherEl = otherInputId ? document.getElementById(otherInputId) : null;
        if (!wardEl) return "";
        if (wardEl.value === "__OTHER__") {
            return otherEl ? otherEl.value.trim() : "";
        }
        return String(wardEl.value || "").trim();
    };

    global.getSelectedPollingUnitValue = function (puSelectId, puOtherInputId) {
        const puEl = document.getElementById(puSelectId);
        const otherEl = puOtherInputId ? document.getElementById(puOtherInputId) : null;
        if (!puEl) return "";
        if (puEl.value === "__OTHER__") {
            return otherEl ? otherEl.value.trim() : "";
        }
        return String(puEl.value || "").trim();
    };
})(window);
