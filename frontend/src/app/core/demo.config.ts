import { Perfil } from './models';

/** Usuários de demonstração (criados pelo seed). SÓ usados quando MODO_DEMO = true. */
export const USUARIOS_DEMO: { perfil: Perfil; rotulo: string; email: string; senha: string }[] = [
  { perfil: 'solicitante', rotulo: 'Médico solicitante', email: 'medico@hospital.gov.br', senha: 'senha123' },
  { perfil: 'regulador', rotulo: 'Médico regulador', email: 'regulador@hospital.gov.br', senha: 'senha123' },
  { perfil: 'nir', rotulo: 'NIR', email: 'nir@hospital.gov.br', senha: 'senha123' },
];
