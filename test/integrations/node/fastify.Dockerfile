FROM node:22

# node:22 ships npm 10, which crashes while resolving this package's peer tree.
RUN npm install -g npm@11.19.1

ADD packages/node /src/packages/node

# Build Node SDK
WORKDIR /src/packages/node
RUN npm i --ignore-scripts
RUN npm run build

# Install Fastify
WORKDIR /src/packages/node/examples/fastify
ADD packages/node/examples/fastify/package*.json ./
RUN npm i

CMD ["node", "index.js"]
