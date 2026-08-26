-- Criar Schema para a Evolution API
CREATE SCHEMA IF NOT EXISTS evolution;

-- Tabela de Clientes SaaS (Oficinas/Tenants)
CREATE TABLE IF NOT EXISTS tenants (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    subdomain VARCHAR(50) UNIQUE NOT NULL,
    cnpj VARCHAR(20) UNIQUE,
    api_key VARCHAR(100) UNIQUE NOT NULL,
    status VARCHAR(20) DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Usuários (Master, Gerentes, Mecânicos)
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    tenant_id INTEGER REFERENCES tenants(id) ON DELETE CASCADE,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL, -- 'master', 'manager', 'mechanic', 'client'
    status VARCHAR(20) DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Clientes da Oficina (Sincronizado)
CREATE TABLE IF NOT EXISTS clientes (
    id SERIAL PRIMARY KEY,
    tenant_id INTEGER REFERENCES tenants(id) ON DELETE CASCADE,
    cod_cli INTEGER NOT NULL,
    name VARCHAR(100) NOT NULL,
    cnpj VARCHAR(20),
    doc VARCHAR(20), -- CPF
    email VARCHAR(100),
    phone VARCHAR(20),
    status VARCHAR(20) DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT unique_tenant_cliente UNIQUE (tenant_id, cod_cli)
);

-- Tabela de Funcionários da Oficina (Sincronizado)
CREATE TABLE IF NOT EXISTS funcionarios (
    id SERIAL PRIMARY KEY,
    tenant_id INTEGER REFERENCES tenants(id) ON DELETE CASCADE,
    cod_fun INTEGER NOT NULL,
    name VARCHAR(100) NOT NULL,
    cpf VARCHAR(20),
    role VARCHAR(50),
    status VARCHAR(20) DEFAULT 'active',
    CONSTRAINT unique_tenant_funcionario UNIQUE (tenant_id, cod_fun)
);

-- Tabela de Vendedores da Oficina (Sincronizado)
CREATE TABLE IF NOT EXISTS vendedores (
    id SERIAL PRIMARY KEY,
    tenant_id INTEGER REFERENCES tenants(id) ON DELETE CASCADE,
    cod_vend INTEGER NOT NULL,
    name VARCHAR(100) NOT NULL,
    commission DOUBLE PRECISION DEFAULT 0.0,
    status VARCHAR(20) DEFAULT 'active',
    CONSTRAINT unique_tenant_vendedor UNIQUE (tenant_id, cod_vend)
);

-- Tabela de Boxes Físicos da Oficina (Web-Only)
CREATE TABLE IF NOT EXISTS boxes (
    id SERIAL PRIMARY KEY,
    tenant_id INTEGER REFERENCES tenants(id) ON DELETE CASCADE,
    name VARCHAR(50) NOT NULL,
    description VARCHAR(255),
    status VARCHAR(20) DEFAULT 'free', -- 'free', 'busy', 'waiting_parts'
    current_os_id INTEGER,
    last_active_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabela de Vendas e Ordens de Serviço (VENDAS onde TIPO_PEDIDO=2)
CREATE TABLE IF NOT EXISTS vendas (
    id SERIAL PRIMARY KEY,
    tenant_id INTEGER REFERENCES tenants(id) ON DELETE CASCADE,
    cod_ven BIGINT NOT NULL,
    tipo_pedido INTEGER NOT NULL,
    data_ven DATE,
    data_hora_ven TIMESTAMP,
    data_entrega TIMESTAMP,
    cod_cli INTEGER,
    cliente_nome VARCHAR(100),
    cod_vend INTEGER,
    veiculo VARCHAR(100),
    modelo VARCHAR(50),
    marca VARCHAR(50),
    placa VARCHAR(20),
    km INTEGER,
    defeito TEXT,
    total_produtos DOUBLE PRECISION DEFAULT 0.0,
    total_servicos DOUBLE PRECISION DEFAULT 0.0,
    total_geral DOUBLE PRECISION DEFAULT 0.0,
    status_os INTEGER,
    status_desc VARCHAR(50),
    obs TEXT, -- OBS_PED
    box_id INTEGER REFERENCES boxes(id) ON DELETE SET NULL, -- Web-Only Box mapping
    dtmudanca TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT unique_tenant_venda UNIQUE (tenant_id, cod_ven)
);

-- Índices para otimização das consultas e portal do cliente
CREATE INDEX IF NOT EXISTS idx_vendas_tenant_placa ON vendas(tenant_id, placa);
CREATE INDEX IF NOT EXISTS idx_vendas_dtmudanca ON vendas(dtmudanca);

-- Tabela de Itens de Venda (Peças/Produtos Sincronizados)
CREATE TABLE IF NOT EXISTS itens_venda (
    id SERIAL PRIMARY KEY,
    tenant_id INTEGER REFERENCES tenants(id) ON DELETE CASCADE,
    cod_ven BIGINT NOT NULL,
    cod_pro INTEGER NOT NULL,
    descricao VARCHAR(150),
    quant DOUBLE PRECISION NOT NULL,
    valor DOUBLE PRECISION NOT NULL,
    valor_custo DOUBLE PRECISION,
    desconto DOUBLE PRECISION,
    cancelado INTEGER DEFAULT 0,
    FOREIGN KEY (tenant_id, cod_ven) REFERENCES vendas(tenant_id, cod_ven) ON DELETE CASCADE
);

-- Tabela de Serviços de Venda (Mão de Obra Sincronizada)
CREATE TABLE IF NOT EXISTS servicos_venda (
    id SERIAL PRIMARY KEY,
    tenant_id INTEGER REFERENCES tenants(id) ON DELETE CASCADE,
    cod_ven BIGINT NOT NULL,
    cod_serv INTEGER NOT NULL,
    descricao VARCHAR(150),
    cod_tec INTEGER,
    tecnico_nome VARCHAR(100),
    qtd DOUBLE PRECISION NOT NULL,
    preco DOUBLE PRECISION NOT NULL,
    desconto DOUBLE PRECISION,
    total DOUBLE PRECISION NOT NULL,
    FOREIGN KEY (tenant_id, cod_ven) REFERENCES vendas(tenant_id, cod_ven) ON DELETE CASCADE
);

-- Tabela de Backups (Web e Local Sincronizado)
CREATE TABLE IF NOT EXISTS backups (
    id SERIAL PRIMARY KEY,
    tenant_id INTEGER REFERENCES tenants(id) ON DELETE CASCADE,
    type VARCHAR(20) NOT NULL, -- 'web', 'local'
    filename VARCHAR(150) NOT NULL,
    status VARCHAR(20) NOT NULL, -- 'success', 'failed'
    size BIGINT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
