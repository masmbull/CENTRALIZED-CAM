FROM node:20-alpine

LABEL org.opencontainers.image.source="https://github.com/masmbull/CENTRALIZED-CAM"

WORKDIR /var/www/html

COPY package.json package-lock.json ./
RUN npm ci --no-audit --no-fund

COPY resources resources
COPY vite.config.ts tailwind.config.js postcss.config.js index.html ./

EXPOSE 5173

CMD ["npm", "run", "dev", "--", "--host"]
