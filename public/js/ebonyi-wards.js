/**
 * Official 171 INEC Electoral Wards (Registration Areas) across all 13 LGAs of Ebonyi State.
 * Always clickable: shows all 171 wards grouped by LGA until an LGA is chosen, filters on LGA change,
 * and auto-selects the matching LGA if a user picks a ward directly first!
 */
(function (global) {
    const WARDS_BY_LGA = {
        'Abakaliki': [
            'Abakpa',
            'Amachi (Ndebo)',
            'Amachi (Ndegu)',
            'Amagu / Enyigba',
            'Amagu Unuhu',
            'Azuiyiokwu Layout',
            'Azuiyi Udene',
            'Azumini / Azugwu',
            'Edda',
            'Izzi Unuhu',
            'Ndiagu',
            'Okpoitumo Ndebor',
            'Okpoitumo Ndiegu',
            'Timber Shed'
        ],
        'Afikpo North': [
            'Amata-Akpoha',
            'Amogu Akpoha',
            'Ibii / Oziza Afikpo',
            'Itim Afikpo',
            'Nkpoghoro Afikpo',
            'Ohaisu Afikpo A',
            'Ohaisu Afikpo B',
            'Poperi Amasiri',
            'Ugwuegu Afikpo',
            'Uwana Afikpo I',
            'Uwana Afikpo II',
            'Zeke Amasiri'
        ],
        'Afikpo South (Edda)': [
            'Amaeke Ekoli',
            'Amaigbo',
            'Amangwu',
            'Amiri Ekoli',
            'Amoso',
            'Ebunwana',
            'Ndioke Ekoli',
            'Nguzu',
            'Ogbu (Amato)',
            'Oso',
            'Owutu'
        ],
        'Ebonyi': [
            'Abakpa',
            'Abofia',
            'Agalegu',
            'Echiaba',
            'Egwudinagu',
            'Enyibichiri I',
            'Enyibichiri II',
            'Kpirikpiri',
            'Mbeke',
            'Ndiagu',
            'Ndiebor',
            'Onuenyim',
            'Urban New Layout'
        ],
        'Ezza North': [
            'Amuda / Amawula',
            'Ekka',
            'Inyere',
            'Ndiaguazu - Umuoghara',
            'Nkomoro',
            'Ogboji',
            'Okposi Umuoghara',
            'Omege Umuezeokoha',
            'Oriuzor',
            'Oshiegbe Umuezeokoha',
            'Umuezeoka'
        ],
        'Ezza South': [
            'Amaezekwe',
            'Amagu / Nsokkara',
            'Amana',
            'Ameka',
            'Amudo / Okoffia',
            'Amuzu',
            'Echara',
            'Ezzama',
            'Ikwuator / Idembia',
            'Onueke Urban',
            'Umunwagu / Idembia'
        ],
        'Ikwo': [
            'Ama Inyima',
            'Echialiike',
            'Eka Awoke',
            'Ekpanwudele',
            'Ekpelu',
            'Enyibichiri',
            'Etam',
            'Igbudu I',
            'Igbudu II',
            'Inyimagu I',
            'Inyimagu II',
            'Ndiagu Amagu I',
            'Ndiagu Amagu II',
            'Ndiagu Echara I',
            'Ndiagu Echara II',
            'Ndufu Alike',
            'Ndufu Amagu I',
            'Ndufu Amagu II',
            'Ndufu Echara',
            'Noyo Alike'
        ],
        'Ishielu': [
            'Agba',
            'Amaezu',
            "Azuinyaba 'A'",
            "Azuinyaba 'B'",
            'Ezillo I',
            'Ezillo II',
            'Ezzagu (Ogboji)',
            'Ezzagu II (Nkomoro)',
            'Iyionu',
            'Nkalagu',
            'Nkalaha',
            'Ntezi',
            'Obeagu',
            'Ohofia',
            'Okpoto',
            'Umuhuali'
        ],
        'Ivo': [
            'Akaeze Ukwu',
            'Amaeze Ishiagu',
            'Amagu',
            'Amonye',
            'Ihenta Ogidi',
            'Iyioji Akaeze',
            'Ndiokoro Ukwu',
            'Ngwogwo',
            'Obinagu',
            'Okue',
            'Umobo'
        ],
        'Izzi': [
            'Agbaja Anyanwuigwe',
            'Agbaja Mgbo',
            'Agbaja Offia Onwe',
            'Ezza Inyimagu Igbuhu',
            'Ezza Inyimagu - Igweledoha',
            'Ezza Inyimagu - Iziogo',
            'Ezza Inyimagu Ndiagu',
            'Igbeagu III',
            'Igbeagu Ndi Ettah',
            'Igbeagu Nduogbu',
            'Mgbalaukwu Inyimagu I',
            'Mgbalaukwu Inyimagu II',
            'Ndieze Inyimagu Mgbabeluzor',
            'Ndieze Inyimagu II Ndiabor Ishiagu'
        ],
        'Ohaozara': [
            'Amaechi Okposi',
            'Ene-Na-Ezeraku (Uburu)',
            'Mgbom Okposi',
            'Obiozara',
            'Okposi Achara',
            'Okposi Okwu',
            'Ugbogologo Ugwulangwu',
            'Uhuotaru Ugwulangwu',
            'Umuchima (Uburu)',
            'Umunaga (Uburu)',
            'Umuobuba (Uburu)'
        ],
        'Ohaukwu': [
            'Effium I',
            'Effium II',
            'Ezzamgbo',
            'Ishi Ngbo I',
            'Ishi Ngbo II',
            'Ngbo',
            'Okposhi I',
            'Okposhi II',
            'Umuagara / Amechi',
            'Umu Ogudu Akpu I',
            'Umu Ogudu Akpu II',
            'Umu Ogudu Oshia',
            'Wigbeke I',
            'Wigbeke II',
            'Wigbeke III'
        ],
        'Onicha': [
            'Abaomege',
            'Agbabor-Isu',
            'Amanator-Isu',
            'Ebia Oshiri',
            'Enuagu-Onicha',
            'Isinkwo-Ukawu',
            'Isi-Onicha',
            'Obeagu-Isu',
            'Oguduokwo Oshiri',
            'Okuzu-Ukawu',
            'Ugwu-Oshiri',
            'Umudomi-Onicha'
        ],
        'Diaspora': [
            'Lagos / South-West Nigeria',
            'Abuja (FCT) / Northern Nigeria',
            'Enugu / Anambra / South-East',
            'Port Harcourt / South-South',
            'United Kingdom / Europe',
            'United States / Canada',
            'Other International Location'
        ]
    };

    function resolveLgaKey(raw) {
        const val = String(raw || '').trim();
        if (!val) return '';
        if (WARDS_BY_LGA[val]) return val;
        const lower = val.toLowerCase();
        if (lower.startsWith('afikpo south') || lower.includes('edda')) return 'Afikpo South (Edda)';
        if (lower.startsWith('onicha')) return 'Onicha';
        if (lower.includes('diaspora') || lower.includes('outside')) return 'Diaspora';
        for (const k of Object.keys(WARDS_BY_LGA)) {
            if (k.toLowerCase() === lower) return k;
        }
        return '';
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

    function populateWards(lgaEl, wardEl, otherEl, preserveWard) {
        if (!lgaEl || !wardEl) return;
        const key = resolveLgaKey(lgaEl.value);
        wardEl.disabled = false;
        wardEl.removeAttribute('disabled');
        wardEl.innerHTML = '';

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = key
            ? `Select Ward in ${key}`
            : 'Select Ward / Community (All 171 Wards)';
        wardEl.appendChild(placeholder);

        if (key && WARDS_BY_LGA[key]) {
            WARDS_BY_LGA[key].forEach((wardName) => {
                const opt = document.createElement('option');
                opt.value = wardName;
                opt.textContent = wardName;
                opt.dataset.lga = key;
                wardEl.appendChild(opt);
            });
        } else {
            Object.keys(WARDS_BY_LGA).forEach((lgaName) => {
                const group = document.createElement('optgroup');
                group.label = lgaName === 'Diaspora'
                    ? 'Diaspora / Outside Ebonyi'
                    : `${lgaName} LGA (${WARDS_BY_LGA[lgaName].length} Wards)`;
                WARDS_BY_LGA[lgaName].forEach((wardName) => {
                    const opt = document.createElement('option');
                    opt.value = wardName;
                    opt.textContent = wardName;
                    opt.dataset.lga = lgaName;
                    group.appendChild(opt);
                });
                wardEl.appendChild(group);
            });
        }

        const otherOpt = document.createElement('option');
        otherOpt.value = '__OTHER__';
        otherOpt.textContent = 'Other / Type Community...';
        wardEl.appendChild(otherOpt);

        if (preserveWard) {
            wardEl.value = preserveWard;
        }

        if (otherEl && wardEl.value !== '__OTHER__') {
            otherEl.value = '';
            otherEl.classList.add('hidden');
            otherEl.required = false;
        }
    }

    global.EBONYI_WARDS_BY_LGA = WARDS_BY_LGA;

    global.bindEbonyiWardDropdown = function (lgaSelectId, wardSelectId, otherInputId) {
        const lgaEl = document.getElementById(lgaSelectId);
        const wardEl = document.getElementById(wardSelectId);
        const otherEl = otherInputId ? document.getElementById(otherInputId) : null;
        if (!lgaEl || !wardEl) return;

        lgaEl.addEventListener('change', () => populateWards(lgaEl, wardEl, otherEl, ''));

        wardEl.addEventListener('change', () => {
            const selectedOpt = wardEl.options[wardEl.selectedIndex];
            const optLga = selectedOpt && selectedOpt.dataset ? selectedOpt.dataset.lga : '';
            if (optLga && !resolveLgaKey(lgaEl.value)) {
                const chosenWard = wardEl.value;
                selectMatchingLgaOption(lgaEl, optLga);
                populateWards(lgaEl, wardEl, otherEl, chosenWard);
            }

            if (otherEl) {
                if (wardEl.value === '__OTHER__') {
                    otherEl.classList.remove('hidden');
                    otherEl.focus();
                } else {
                    otherEl.classList.add('hidden');
                    otherEl.value = '';
                }
            }
        });

        populateWards(lgaEl, wardEl, otherEl, '');
    };

    global.getSelectedWardValue = function (wardSelectId, otherInputId) {
        const wardEl = document.getElementById(wardSelectId);
        const otherEl = otherInputId ? document.getElementById(otherInputId) : null;
        if (!wardEl) return '';
        if (wardEl.value === '__OTHER__') {
            return otherEl ? otherEl.value.trim() : '';
        }
        return String(wardEl.value || '').trim();
    };
})(window);
