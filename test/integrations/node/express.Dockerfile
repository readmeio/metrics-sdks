FROM node:22

# node:22 ships npm 10, which crashes while resolving this package's peer tree.
RUN npm install -g npm@11.19.1

ADD packages/node /src/packages/node

# Build Node SDK
WORKDIR /src/packages/node
RUN npm i --ignore-scripts
RUN npm run build

# Install Express
WORKDIR /src/packages/node/examples/express
ADD packages/node/examples/express/package*.json ./
RUN npm i

CMD ["node", "index.js"]
