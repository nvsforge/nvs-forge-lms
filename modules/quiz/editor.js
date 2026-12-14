(()=>{
 const h=wp.element.createElement,t=s=>(window.forgeQuizLabels||{})[s]||s;
 wp.blocks.registerBlockType('forge/quiz',{
  apiVersion:window.nvsflBlockApiVersion || 2,title:t('Forge Quiz'),icon:'clipboard',category:'widgets',
  attributes:{quizId:{type:'number',default:0},displayMode:{type:'string',default:'all'}},
  edit:({attributes,setAttributes})=>{
   const quizzes=window.forgeQuizOptions||[], value=String(attributes.quizId||0);
   const options=[{label:t('Choose a quiz'),value:'0'},...quizzes];
   if(value!=='0'&&!options.some(option=>option.value===value))options.push({label:t('Unavailable quiz')+' (ID '+value+')',value});
   return h('div',wp.blockEditor.useBlockProps({style:{border:'1px solid currentColor',borderRadius:10,padding:16}}),h('strong',null,t('Forge Quiz')),h(wp.components.SelectControl,{label:t('Select quiz'),value,options,help:quizzes.length?'':t('No published quizzes found.'),onChange:v=>setAttributes({quizId:Number(v)||0})}),h(wp.components.SelectControl,{label:t('Display mode'),value:attributes.displayMode||'all',options:[{label:t('All questions'),value:'all'},{label:t('One question at a time'),value:'single'}],onChange:v=>setAttributes({displayMode:v})}));
  },save:()=>null
 });
})();
