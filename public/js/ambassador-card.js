/**
 * Anyi Ga Emeya 2027 — Official Digital Ambassador ID Card Generator (1080x1350 HD PNG)
 * Self-hosted canvas renderer with ISO-18004 scannable QR code & client-side photo framing.
 */
(function (global) {
    'use strict';

    function safeStr(v, fallback) {
        const s = String(v == null ? '' : v).trim();
        return s !== '' ? s : (fallback || '');
    }

    function drawRoundedRect(ctx, x, y, w, h, r) {
        const rad = Math.min(r, w / 2, h / 2);
        ctx.beginPath();
        ctx.moveTo(x + rad, y);
        ctx.arcTo(x + w, y, x + w, y + h, rad);
        ctx.arcTo(x + w, y + h, x, y + h, rad);
        ctx.arcTo(x, y + h, x, y, rad);
        ctx.arcTo(x, y, x + w, y, rad);
        ctx.closePath();
    }

    function wrapText(ctx, text, maxWidth, maxLines) {
        const words = String(text || '').split(/\s+/).filter(Boolean);
        if (!words.length) return [''];
        const lines = [];
        let cur = words[0];
        for (let i = 1; i < words.length; i++) {
            const candidate = cur + ' ' + words[i];
            if (ctx.measureText(candidate).width <= maxWidth) {
                cur = candidate;
            } else {
                lines.push(cur);
                cur = words[i];
                if (maxLines && lines.length >= maxLines - 1) {
                    const rest = words.slice(i).join(' ');
                    let trimmed = rest;
                    while (trimmed.length > 3 && ctx.measureText(trimmed + '...').width > maxWidth) {
                        trimmed = trimmed.slice(0, -1).trim();
                    }
                    lines.push(trimmed === rest ? rest : trimmed + '...');
                    return lines;
                }
            }
        }
        lines.push(cur);
        return lines;
    }

    function fitText(ctx, text, maxWidth) {
        const str = String(text || '');
        if (ctx.measureText(str).width <= maxWidth) return str;
        let t = str;
        while (t.length > 3 && ctx.measureText(t + '...').width > maxWidth) {
            t = t.slice(0, -1).trim();
        }
        return t + '...';
    }

    function loadImageSafe(src) {
        return new Promise((resolve) => {
            if (!src) { resolve(null); return; }
            const img = new Image();
            if (!String(src).startsWith('data:')) {
                img.crossOrigin = 'anonymous';
            }
            const timer = setTimeout(() => resolve(null), 4000);
            img.onload = () => { clearTimeout(timer); resolve(img); };
            img.onerror = () => { clearTimeout(timer); resolve(null); };
            img.src = src;
        });
    }

    function getInitials(name) {
        const parts = safeStr(name, 'AE').split(/\s+/).filter(Boolean);
        if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
        return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
    }

    function drawCoverImage(ctx, img, cx, cy, r) {
        const iw = img.naturalWidth || img.width;
        const ih = img.naturalHeight || img.height;
        if (!iw || !ih) return;
        const scale = Math.max((r * 2) / iw, (r * 2) / ih);
        const dw = iw * scale;
        const dh = ih * scale;
        ctx.save();
        ctx.beginPath();
        ctx.arc(cx, cy, r, 0, Math.PI * 2);
        ctx.closePath();
        ctx.clip();
        ctx.drawImage(img, cx - dw / 2, cy - dh / 2, dw, dh);
        ctx.restore();
    }

    function drawQrCode(ctx, text, x, y, size) {
        drawRoundedRect(ctx, x - 14, y - 14, size + 28, size + 28, 22);
        ctx.fillStyle = '#FFFFFF';
        ctx.fill();
        ctx.lineWidth = 3;
        ctx.strokeStyle = 'rgba(245, 158, 11, 0.8)';
        ctx.stroke();

        if (typeof global.qrcode !== 'function') {
            ctx.fillStyle = '#04120B';
            ctx.font = 'bold 20px Inter, system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('QR Ready', x + size / 2, y + size / 2);
            return;
        }

        try {
            const qr = global.qrcode(0, 'M');
            qr.addData(text);
            qr.make();
            const count = qr.getModuleCount();
            const cell = size / count;
            ctx.fillStyle = '#03150D';
            for (let row = 0; row < count; row++) {
                for (let col = 0; col < count; col++) {
                    if (qr.isDark(row, col)) {
                        const rx = Math.floor(x + col * cell);
                        const ry = Math.floor(y + row * cell);
                        const rw = Math.ceil(x + (col + 1) * cell) - rx;
                        const rh = Math.ceil(y + (row + 1) * cell) - ry;
                        ctx.fillRect(rx, ry, rw, rh);
                    }
                }
            }
        } catch {
            ctx.fillStyle = '#04120B';
            ctx.font = 'bold 18px Inter, system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('Scan Link', x + size / 2, y + size / 2);
        }
    }

    async function render(canvasEl, member, photoDataUrl) {
        if (!canvasEl || !member) return null;
        const W = 1080;
        const H = 1350;
        canvasEl.width = W;
        canvasEl.height = H;
        const ctx = canvasEl.getContext('2d');
        if (!ctx) return null;

        const fullName = safeStr(member.full_name, 'Grassroots Ambassador');
        const memberCode = safeStr(member.member_code, 'GR-EBN-2027');
        const lga = safeStr(member.lga, 'Ebonyi State');
        const ward = safeStr(member.ward, 'Official Ward');
        const pu = safeStr(member.polling_unit, 'Polling Unit');
        const community = safeStr(member.community_name, 'Community Mobilizer');
        const rank = safeStr(member.rank || member.role, 'Official Grassroots Ambassador');
        const inviteUrl = safeStr(
            member.invite_url,
            'https://anyigaemeya.org/grassroots?ref=' + encodeURIComponent(memberCode)
        );

        // Background rich emerald-obsidian gradient
        const bg = ctx.createLinearGradient(0, 0, W, H);
        bg.addColorStop(0, '#041E13');
        bg.addColorStop(0.45, '#072E1D');
        bg.addColorStop(0.85, '#041710');
        bg.addColorStop(1, '#020B07');
        ctx.fillStyle = bg;
        ctx.fillRect(0, 0, W, H);

        // Subtle emerald/gold radial ambient lights
        const glowTop = ctx.createRadialGradient(W / 2, 180, 40, W / 2, 180, 520);
        glowTop.addColorStop(0, 'rgba(34, 229, 122, 0.22)');
        glowTop.addColorStop(1, 'rgba(34, 229, 122, 0)');
        ctx.fillStyle = glowTop;
        ctx.fillRect(0, 0, W, 720);

        const glowBot = ctx.createRadialGradient(W - 140, H - 160, 20, W - 140, H - 160, 420);
        glowBot.addColorStop(0, 'rgba(245, 158, 11, 0.16)');
        glowBot.addColorStop(1, 'rgba(245, 158, 11, 0)');
        ctx.fillStyle = glowBot;
        ctx.fillRect(0, 700, W, H - 700);

        // Outer luxury gold double frame
        drawRoundedRect(ctx, 34, 34, W - 68, H - 68, 44);
        ctx.lineWidth = 4;
        const goldGrad = ctx.createLinearGradient(0, 0, W, H);
        goldGrad.addColorStop(0, '#FDE68A');
        goldGrad.addColorStop(0.4, '#F59E0B');
        goldGrad.addColorStop(0.75, '#22E57A');
        goldGrad.addColorStop(1, '#FDE68A');
        ctx.strokeStyle = goldGrad;
        ctx.stroke();

        drawRoundedRect(ctx, 50, 50, W - 100, H - 100, 34);
        ctx.lineWidth = 1.5;
        ctx.strokeStyle = 'rgba(253, 230, 138, 0.28)';
        ctx.stroke();

        // Top Gold Header Bar
        drawRoundedRect(ctx, 52, 52, W - 104, 148, 32);
        const hdrGrad = ctx.createLinearGradient(52, 52, W - 52, 200);
        hdrGrad.addColorStop(0, '#093823');
        hdrGrad.addColorStop(1, '#041C11');
        ctx.fillStyle = hdrGrad;
        ctx.fill();

        const [badgeImg, userPhoto] = await Promise.all([
            loadImageSafe('/images/favicon.jpg'),
            photoDataUrl ? loadImageSafe(photoDataUrl) : Promise.resolve(null),
        ]);

        // Campaign mini emblem on top-left
        if (badgeImg) {
            ctx.save();
            ctx.beginPath();
            ctx.arc(128, 126, 44, 0, Math.PI * 2);
            ctx.closePath();
            ctx.fillStyle = '#F59E0B';
            ctx.fill();
            ctx.restore();
            drawCoverImage(ctx, badgeImg, 128, 126, 40);
        }

        ctx.textAlign = 'left';
        ctx.fillStyle = '#FDE68A';
        ctx.font = '800 22px Inter, system-ui, sans-serif';
        ctx.fillText('ANYI GA EMEYA 2027 • OFFICIAL GRASSROOTS AMBASSADOR', 194, 114);
        ctx.fillStyle = '#22E57A';
        ctx.font = '700 20px Inter, system-ui, sans-serif';
        ctx.fillText('EBONYI STATE GOVERNORSHIP • DR. IFEANYI CHUKWUMA ODII', 194, 148);

        // Supporter circular portrait frame
        const cx = W / 2;
        const cy = 368;
        const r = 132;

        // Soft halo behind portrait
        const halo = ctx.createRadialGradient(cx, cy, r - 10, cx, cy, r + 42);
        halo.addColorStop(0, 'rgba(245, 158, 11, 0.45)');
        halo.addColorStop(1, 'rgba(245, 158, 11, 0)');
        ctx.fillStyle = halo;
        ctx.beginPath();
        ctx.arc(cx, cy, r + 42, 0, Math.PI * 2);
        ctx.fill();

        // Outer gold ring
        ctx.beginPath();
        ctx.arc(cx, cy, r + 10, 0, Math.PI * 2);
        ctx.fillStyle = goldGrad;
        ctx.fill();

        // Inner dark ring
        ctx.beginPath();
        ctx.arc(cx, cy, r, 0, Math.PI * 2);
        ctx.fillStyle = '#041A10';
        ctx.fill();

        if (userPhoto) {
            drawCoverImage(ctx, userPhoto, cx, cy, r - 2);
        } else {
            // Stylish emerald-gold monogram crest fallback
            const crest = ctx.createLinearGradient(cx - r, cy - r, cx + r, cy + r);
            crest.addColorStop(0, '#0D4A2F');
            crest.addColorStop(1, '#042014');
            ctx.fillStyle = crest;
            ctx.beginPath();
            ctx.arc(cx, cy, r - 2, 0, Math.PI * 2);
            ctx.fill();
            ctx.fillStyle = '#FDE68A';
            ctx.font = '900 84px Inter, system-ui, sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText(getInitials(fullName), cx, cy + 4);
            ctx.textBaseline = 'alphabetic';
        }

        // Verified badge pill under portrait
        drawRoundedRect(ctx, cx - 180, 488, 360, 48, 24);
        ctx.fillStyle = '#22E57A';
        ctx.fill();
        ctx.fillStyle = '#04120B';
        ctx.font = '900 20px Inter, system-ui, sans-serif';
        ctx.textAlign = 'center';
        ctx.fillText('✓ VERIFIED AMBASSADOR', cx, 519);

        // Supporter Full Name (wrapped safely up to 2 lines)
        ctx.fillStyle = '#FFFFFF';
        ctx.font = '900 56px Inter, system-ui, sans-serif';
        const nameLines = wrapText(ctx, fullName.toUpperCase(), W - 160, 2);
        let curY = 602;
        nameLines.forEach((ln) => {
            ctx.fillText(ln, cx, curY);
            curY += 62;
        });

        // Rank & Member ID Pill row
        const pillY = curY - 4;
        ctx.font = '800 24px Inter, system-ui, sans-serif';
        const rankText = '🏅 ' + fitText(ctx, rank.toUpperCase(), 540);
        const rankW = Math.min(620, Math.max(280, ctx.measureText(rankText).width + 54));
        drawRoundedRect(ctx, cx - rankW / 2, pillY, rankW, 48, 24);
        ctx.fillStyle = 'rgba(245, 158, 11, 0.2)';
        ctx.fill();
        ctx.lineWidth = 2;
        ctx.strokeStyle = 'rgba(253, 230, 138, 0.65)';
        ctx.stroke();
        ctx.fillStyle = '#FDE68A';
        ctx.fillText(rankText, cx, pillY + 32);

        // Member ID prominent line
        const idY = pillY + 86;
        ctx.fillStyle = '#94A3B8';
        ctx.font = '700 20px Inter, system-ui, sans-serif';
        ctx.fillText('MEMBER ID', cx, idY);
        ctx.fillStyle = '#22E57A';
        ctx.font = '900 40px "JetBrains Mono", monospace';
        ctx.fillText(memberCode, cx, idY + 46);

        // Details Box (LGA / Ward / Polling Unit / Community)
        const boxY = Math.max(820, idY + 72);
        const boxH = 216;
        drawRoundedRect(ctx, 84, boxY, W - 168, boxH, 28);
        ctx.fillStyle = 'rgba(0, 0, 0, 0.42)';
        ctx.fill();
        ctx.lineWidth = 1.5;
        ctx.strokeStyle = 'rgba(34, 229, 122, 0.32)';
        ctx.stroke();

        const colLeft = 124;
        const colRight = W / 2 + 24;
        const halfW = (W - 248) / 2 - 20;

        ctx.textAlign = 'left';
        const drawField = (label, value, x, y, maxW, accent) => {
            ctx.fillStyle = '#94A3B8';
            ctx.font = '800 17px Inter, system-ui, sans-serif';
            ctx.fillText(label, x, y);
            ctx.fillStyle = accent || '#FFFFFF';
            ctx.font = '800 27px Inter, system-ui, sans-serif';
            ctx.fillText(fitText(ctx, value, maxW), x, y + 36);
        };

        drawField('LOCAL GOVT. AREA (LGA)', lga, colLeft, boxY + 50, halfW, '#22E57A');
        drawField('REGISTRATION WARD', ward, colRight, boxY + 50, halfW, '#FFFFFF');
        drawField('COMMUNITY / VILLAGE', community, colLeft, boxY + 146, halfW, '#FDE68A');
        drawField('POLLING UNIT', pu, colRight, boxY + 146, halfW, '#FFFFFF');

        // Horizontal divider line inside box
        ctx.beginPath();
        ctx.moveTo(116, boxY + 108);
        ctx.lineTo(W - 116, boxY + 108);
        ctx.lineWidth = 1;
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.1)';
        ctx.stroke();

        // Bottom Verified QR Footer Strip
        const footY = 1072;
        drawRoundedRect(ctx, 84, footY, W - 168, 206, 28);
        ctx.fillStyle = 'rgba(7, 36, 24, 0.92)';
        ctx.fill();
        ctx.lineWidth = 2;
        ctx.strokeStyle = 'rgba(245, 158, 11, 0.45)';
        ctx.stroke();

        const qrSize = 148;
        drawQrCode(ctx, inviteUrl, 122, footY + 29, qrSize);

        ctx.textAlign = 'left';
        ctx.fillStyle = '#FDE68A';
        ctx.font = '900 26px Inter, system-ui, sans-serif';
        ctx.fillText('SCAN TO JOIN MY TEAM', 316, footY + 66);

        ctx.fillStyle = '#E2E8F0';
        ctx.font = '600 21px Inter, system-ui, sans-serif';
        ctx.fillText('Join the official Ebonyi 2027 Grassroots', 316, footY + 102);
        ctx.fillText('Movement and register your Polling Unit.', 316, footY + 130);

        ctx.fillStyle = '#22E57A';
        ctx.font = '800 22px "JetBrains Mono", monospace';
        ctx.fillText('anyigaemeya.org/grassroots?ref=' + fitText(ctx, memberCode, 200), 316, footY + 172);

        return canvasEl;
    }

    function downloadPng(canvasEl, memberCode) {
        if (!canvasEl) return;
        const safeCode = safeStr(memberCode, 'Ambassador').replace(/[^A-Za-z0-9_-]/g, '');
        const filename = 'AnyiGaEmeya-2027-' + safeCode + '.png';
        try {
            const url = canvasEl.toDataURL('image/png');
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            a.remove();
        } catch {
            // Canvas fallback
        }
    }

    function shareCard(canvasEl, member) {
        if (!canvasEl || !member) return;
        const memberCode = safeStr(member.member_code, 'GR-2027');
        const inviteUrl = safeStr(member.invite_url, 'https://anyigaemeya.org/grassroots?ref=' + encodeURIComponent(memberCode));
        const shareText = `I am an Official Anyi Ga Emeya 2027 Grassroots Ambassador for Dr. Ifeanyi Chukwuma Odii (${member.lga} LGA • ${member.community_name}). Join my team here: ${inviteUrl}`;
        const safeCode = memberCode.replace(/[^A-Za-z0-9_-]/g, '');

        const openFallback = () => {
            downloadPng(canvasEl, memberCode);
            window.open('https://wa.me/?text=' + encodeURIComponent(shareText), '_blank', 'noopener');
        };

        try {
            canvasEl.toBlob((blob) => {
                if (!blob) { openFallback(); return; }
                try {
                    const file = new File([blob], 'AnyiGaEmeya-2027-' + safeCode + '.png', { type: 'image/png' });
                    if (navigator.canShare && navigator.canShare({ files: [file] })) {
                        navigator.share({
                            title: 'Official Anyi Ga Emeya 2027 Ambassador Card',
                            text: shareText,
                            files: [file],
                        }).catch(() => {});
                        return;
                    }
                } catch {}
                openFallback();
            }, 'image/png');
        } catch {
            openFallback();
        }
    }

    global.AnyichuksAmbassadorCard = {
        render,
        downloadPng,
        shareCard,
    };
})(window);
