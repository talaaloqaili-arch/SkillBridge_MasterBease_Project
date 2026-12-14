document.addEventListener('DOMContentLoaded', () => {
    const dashboard = document.getElementById('adminDashboard');
    if (!dashboard) return;

    const chartColors = {
        navy: getComputedStyle(document.documentElement).getPropertyValue('--navy').trim() || '#001830',
        gold: getComputedStyle(document.documentElement).getPropertyValue('--y').trim() || '#e5b000',
        blue: getComputedStyle(document.documentElement).getPropertyValue('--blue').trim() || '#2857a4',
        success: getComputedStyle(document.documentElement).getPropertyValue('--ok').trim() || '#16a34a',
        danger: getComputedStyle(document.documentElement).getPropertyValue('--bad').trim() || '#dc2626',
        text: getComputedStyle(document.documentElement).getPropertyValue('--mu').trim() || '#657487',
        border: getComputedStyle(document.documentElement).getPropertyValue('--bd').trim() || '#e3e9f0',
    };
    let statusesData = {};
    let statusSegments = [];
    let hoveredStatusIndex = -1;
    let topSkillsData = [];
    let skillRows = [];
    let hoveredSkillIndex = -1;

    function prepareCanvas(canvasId) {
        const canvas = document.getElementById(canvasId);
        const fallback = canvas.parentElement.querySelector('[data-dashboard-chart-fallback]');
        canvas.hidden = false;
        if (fallback) fallback.hidden = true;
        const bounds = canvas.getBoundingClientRect();
        const pixelRatio = window.devicePixelRatio || 1;
        canvas.width = Math.round(bounds.width * pixelRatio);
        canvas.height = Math.round(bounds.height * pixelRatio);

        const context = canvas.getContext('2d');
        if (!context) {
            canvas.hidden = true;
            if (fallback) fallback.hidden = false;
            return null;
        }

        context.scale(pixelRatio, pixelRatio);
        return { context, width: bounds.width, height: bounds.height };
    }

    function updateStatuses(statuses) {
        statusesData = statuses;
        const chart = prepareCanvas('dashboardStatuses');
        if (!chart) return;

        const { context, width, height } = chart;
        const entries = Object.entries(statusesData).map(([label, value]) => [label, Number(value)]);
        const colors = [chartColors.gold, chartColors.blue, chartColors.success, chartColors.danger];
        const total = entries.reduce((sum, [, value]) => sum + value, 0);
        const centerX = width / 2;
        const centerY = height * 0.38;
        const outerRadius = Math.min(width * 0.3, height * 0.36);
        const innerRadius = outerRadius * 0.68;
        let startOffset = 0;
        statusSegments = [];

        entries.forEach(([, value], index) => {
            const endOffset = total ? startOffset + (value / total) * Math.PI * 2 : startOffset;
            const startAngle = startOffset - Math.PI / 2;
            const endAngle = endOffset - Math.PI / 2;
            if (value > 0) {
                const segment = { index, label: entries[index][0], value, startOffset, endOffset, startAngle, endAngle };
                statusSegments.push(segment);
                const isHovered = hoveredStatusIndex === index;
                context.beginPath();
                context.arc(centerX, centerY, outerRadius + (isHovered ? 6 : 0), startAngle, endAngle);
                context.arc(centerX, centerY, innerRadius, endAngle, startAngle, true);
                context.closePath();
                context.fillStyle = colors[index % colors.length];
                if (isHovered) {
                    context.shadowColor = colors[index % colors.length];
                    context.shadowBlur = 10;
                }
                context.fill();
                context.shadowBlur = 0;
            }
            startOffset = endOffset;
        });

        const hoveredSegment = statusSegments.find((segment) => segment.index === hoveredStatusIndex);
        context.textAlign = 'center';
        context.textBaseline = 'middle';
        context.fillStyle = chartColors.navy;
        context.font = '700 24px Inter, sans-serif';
        context.fillText(new Intl.NumberFormat().format(hoveredSegment ? hoveredSegment.value : total), centerX, centerY - 5);
        context.fillStyle = chartColors.text;
        context.font = '12px Inter, sans-serif';
        context.fillText(
            hoveredSegment ? hoveredSegment.label.charAt(0).toUpperCase() + hoveredSegment.label.slice(1) : 'Exchanges',
            centerX,
            centerY + 17,
        );

        context.font = '12px Inter, sans-serif';
        let legendX = 8;
        let legendY = height - 38;
        const legendLineHeight = 19;
        entries.forEach(([label, value], index) => {
            const legendText = `${label.charAt(0).toUpperCase()}${label.slice(1)} ${new Intl.NumberFormat().format(value)}`;
            const itemWidth = 12 + context.measureText(legendText).width + 14;
            if (legendX + itemWidth > width - 8) {
                legendX = 8;
                legendY += legendLineHeight;
            }
            context.beginPath();
            context.arc(legendX + 4, legendY, 4, 0, Math.PI * 2);
            context.fillStyle = colors[index % colors.length];
            context.fill();
            context.textAlign = 'left';
            context.fillStyle = chartColors.text;
            context.fillText(legendText, legendX + 12, legendY);
            legendX += itemWidth;
        });

        if (hoveredSegment) {
            const tooltipText = `${hoveredSegment.label.charAt(0).toUpperCase()}${hoveredSegment.label.slice(1)}: ${new Intl.NumberFormat().format(hoveredSegment.value)}`;
            context.font = '12px Inter, sans-serif';
            const tooltipWidth = Math.min(width - 12, context.measureText(tooltipText).width + 16);
            const midpoint = (hoveredSegment.startAngle + hoveredSegment.endAngle) / 2;
            const tooltipCenterX = centerX + Math.cos(midpoint) * outerRadius * 0.72;
            const tooltipCenterY = centerY + Math.sin(midpoint) * outerRadius * 0.72;
            const tooltipX = Math.max(6, Math.min(width - tooltipWidth - 6, tooltipCenterX - tooltipWidth / 2));
            const tooltipY = Math.max(4, Math.min(height - 26, tooltipCenterY - 28));
            context.fillStyle = chartColors.gold;
            context.fillRect(tooltipX, tooltipY, tooltipWidth, 22);
            context.fillStyle = chartColors.navy;
            context.textAlign = 'left';
            context.fillText(tooltipText, tooltipX + 8, tooltipY + 11, tooltipWidth - 16);
        }
    }

    const statusesCanvas = document.getElementById('dashboardStatuses');
    statusesCanvas.addEventListener('pointermove', (event) => {
        const bounds = statusesCanvas.getBoundingClientRect();
        const centerX = bounds.width / 2;
        const centerY = bounds.height * 0.38;
        const pointerX = event.clientX - bounds.left - centerX;
        const pointerY = event.clientY - bounds.top - centerY;
        const distance = Math.hypot(pointerX, pointerY);
        const outerRadius = Math.min(bounds.width * 0.3, bounds.height * 0.36);
        const innerRadius = outerRadius * 0.68;
        let nextIndex = -1;

        if (distance >= innerRadius && distance <= outerRadius + 6) {
            const angle = Math.atan2(pointerY, pointerX);
            const angleOffset = (angle + Math.PI / 2 + Math.PI * 2) % (Math.PI * 2);
            const hoveredSegment = statusSegments.find((segment) => (
                angleOffset >= segment.startOffset && angleOffset < segment.endOffset
            ));
            if (hoveredSegment) nextIndex = hoveredSegment.index;
        }

        if (nextIndex === hoveredStatusIndex) return;
        hoveredStatusIndex = nextIndex;
        statusesCanvas.style.cursor = nextIndex >= 0 ? 'pointer' : '';
        const segment = statusSegments.find((item) => item.index === nextIndex);
        statusesCanvas.setAttribute(
            'aria-label',
            segment ? `${segment.label}: ${segment.value} exchanges` : 'Exchanges grouped by status',
        );
        updateStatuses(statusesData);
    });

    statusesCanvas.addEventListener('pointerleave', () => {
        if (hoveredStatusIndex === -1) return;
        hoveredStatusIndex = -1;
        statusesCanvas.style.cursor = '';
        statusesCanvas.setAttribute('aria-label', 'Exchanges grouped by status');
        updateStatuses(statusesData);
    });

    function updateTopSkills(skills) {
        topSkillsData = skills;
        const chart = prepareCanvas('dashboardTopSkills');
        if (!chart) return;

        const { context, width, height } = chart;
        const entries = topSkillsData.slice(0, 5);
        skillRows = [];
        if (!entries.length) {
            context.fillStyle = chartColors.text;
            context.font = '13px Inter, sans-serif';
            context.textAlign = 'center';
            context.textBaseline = 'middle';
            context.fillText('No skills to display.', width / 2, height / 2);
            return;
        }

        const maxValue = Math.max(1, ...entries.map((skill) => Number(skill.listings_count)));
        const labelWidth = Math.min(width * 0.38, 180);
        const barX = labelWidth + 12;
        const countWidth = 38;
        const barWidth = Math.max(1, width - barX - countWidth - 14);
        const rowHeight = (height - 28) / entries.length;

        entries.forEach((skill, index) => {
            const value = Number(skill.listings_count);
            const centerY = 14 + rowHeight * (index + 0.5);
            const isHovered = hoveredSkillIndex === index;
            let label = skill.name;
            context.font = '12px Inter, sans-serif';
            while (label.length > 1 && context.measureText(label).width > labelWidth - 8) {
                label = `${label.slice(0, -2)}…`;
            }

            skillRows.push({ index, centerY, rowHeight, barX, barWidth, skill, value });
            context.textAlign = 'left';
            context.textBaseline = 'middle';
            context.fillStyle = chartColors.text;
            context.fillText(label, 0, centerY);
            context.fillStyle = chartColors.border;
            context.fillRect(barX, centerY - 6, barWidth, 12);
            context.fillStyle = chartColors.gold;
            if (isHovered) {
                context.shadowColor = chartColors.gold;
                context.shadowBlur = 8;
            }
            context.fillRect(barX, centerY - (isHovered ? 8 : 6), barWidth * value / maxValue, isHovered ? 16 : 12);
            context.shadowBlur = 0;
            context.textAlign = 'right';
            context.fillStyle = chartColors.text;
            context.fillText(new Intl.NumberFormat().format(value), width - 2, centerY);

            if (isHovered) {
                const itemLabel = `${skill.name} · ${value} ${value === 1 ? 'listing' : 'listings'}`;
                context.font = '12px Inter, sans-serif';
                const tooltipWidth = Math.min(width - 12, context.measureText(itemLabel).width + 16);
                const tooltipX = Math.max(6, Math.min(width - tooltipWidth - 6, barX + barWidth - tooltipWidth));
                const tooltipY = Math.max(4, centerY - 28);
                context.fillStyle = chartColors.gold;
                context.fillRect(tooltipX, tooltipY, tooltipWidth, 22);
                context.fillStyle = chartColors.navy;
                context.textAlign = 'left';
                context.fillText(itemLabel, tooltipX + 8, tooltipY + 11, tooltipWidth - 16);
            }
        });
    }

    const skillsCanvas = document.getElementById('dashboardTopSkills');
    skillsCanvas.addEventListener('pointermove', (event) => {
        const bounds = skillsCanvas.getBoundingClientRect();
        const pointerY = event.clientY - bounds.top;
        const hoveredRow = skillRows.find((row) => (
            pointerY >= row.centerY - row.rowHeight / 2
            && pointerY <= row.centerY + row.rowHeight / 2
        ));
        const nextIndex = hoveredRow ? hoveredRow.index : -1;
        if (nextIndex === hoveredSkillIndex) return;

        hoveredSkillIndex = nextIndex;
        skillsCanvas.style.cursor = hoveredRow ? 'pointer' : '';
        skillsCanvas.setAttribute(
            'aria-label',
            hoveredRow
                ? `${hoveredRow.skill.name}: ${hoveredRow.value} ${hoveredRow.value === 1 ? 'listing' : 'listings'}`
                : 'Most listed skills by listing count',
        );
        updateTopSkills(topSkillsData);
    });

    skillsCanvas.addEventListener('pointerleave', () => {
        if (hoveredSkillIndex === -1) return;
        hoveredSkillIndex = -1;
        skillsCanvas.style.cursor = '';
        skillsCanvas.setAttribute('aria-label', 'Most listed skills by listing count');
        updateTopSkills(topSkillsData);
    });

    let resizeTimer;
    window.addEventListener('resize', () => {
        window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(() => {
            updateStatuses(statusesData);
            updateTopSkills(topSkillsData);
        }, 100);
    });

    updateStatuses(JSON.parse(dashboard.dataset.initialStatuses));
    updateTopSkills(JSON.parse(dashboard.dataset.initialTopSkills));
});
