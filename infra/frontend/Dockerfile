FROM node:20-alpine

WORKDIR /var/www/html

COPY package.json package-lock.json ./
RUN npm install

COPY resources/js resources/js
COPY vite.config.ts tailwind.config.js postcss.config.js index.html ./

EXPOSE 5173

CMD ["npm", "run", "dev", "--", "--host"]
