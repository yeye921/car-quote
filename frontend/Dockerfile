FROM node:24-slim

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .

EXPOSE 5173
# --host: 컨테이너 밖(내 브라우저)에서 접속할 수 있게 한다
CMD ["npm", "run", "dev", "--", "--host"]
