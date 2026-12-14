(function(){
const forgeT = k => (window.forgeLmsStrings || {})[k] || k;
(function(wp){
 const el=wp.element.createElement;
 const {registerBlockType}=wp.blocks;
 const {useBlockProps}=wp.blockEditor;
 const {TextControl,TextareaControl,Button,SelectControl,Notice}=wp.components;
 const defaultQuestion=()=>({prompt:'',choices:['','',''],correct:0,explanation:''});
 const settings = {
  apiVersion:window.nvsflBlockApiVersion || 2,title:forgeT("Forge Practice"),icon:'welcome-learn-more',category:'widgets',
  description:forgeT("Ungraded multiple-choice exercises with instant feedback."),
  attributes:{displayMode:{type:'string',default:'all'},heading:{type:'string',default:''},questions:{type:'array',default:[{prompt:'She ___ from France.',choices:['am','is','are'],correct:1,explanation:'We use “is” with she.'}]}},
  edit:function(props){
   const a=props.attributes, qs=a.questions||[];
   const [closed,setClosed]=wp.element.useState({});

   const setQ=(index,patch)=>props.setAttributes({questions:qs.map((q,i)=>i===index?Object.assign({},q,patch):q)});
   const fields=[el('strong',{key:'title'},forgeT('Forge Practice')),el(TextControl,{key:"heading",label:forgeT("Heading (optional)"),value:a.heading||"",onChange:v=>props.setAttributes({heading:v})})];
   fields.push(el(SelectControl,{key:'displayMode',label:forgeT('Display mode'),value:a.displayMode||'all',options:[{label:forgeT('All questions'),value:'all'},{label:forgeT('One question at a time'),value:'single'}],onChange:v=>props.setAttributes({displayMode:v})}));
   qs.forEach((q,i)=>{
    fields.push(el('div',{key:'q'+i,className:'nvs-forge-practice-editor-question'},
     el(Button,{variant:'tertiary',className:'forge-practice-toggle','aria-expanded':!closed[i],onClick:()=>setClosed(old=>({...old,[i]:!old[i]}))},(closed[i]?'▸ ':'▾ ')+forgeT('Question ')+(i+1)),
     el('div',{hidden:!!closed[i]},
     el(TextareaControl,{label:forgeT("Question"),value:q.prompt||'',onChange:v=>setQ(i,{prompt:v})}),
     ...(q.choices||[]).map((c,j)=>el('div',{key:'c'+j,className:'nvs-forge-practice-editor-choice'},
      el('input',{type:'radio',name:'forge-practice-correct-'+props.clientId+'-'+i,checked:Number(q.correct||0)===j,'aria-label':forgeT('Correct answer')+' '+(j+1),onChange:()=>setQ(i,{correct:j})}),
      el('label',{className:'forge-practice-choice-label'},el('span',null,forgeT('Choice ')+(j+1)),el('input',{type:'text',value:c,onChange:e=>setQ(i,{choices:q.choices.map((old,k)=>k===j?e.target.value:old)})})),
      el(Button,{variant:'secondary',className:'forge-practice-remove',label:forgeT('Remove choice'),'aria-label':forgeT('Remove choice'),isDestructive:true,disabled:q.choices.length<=2,onClick:()=>{
       const correct=Number(q.correct||0);
       setQ(i,{choices:q.choices.filter((_,k)=>k!==j),correct:correct===j?0:correct>j?correct-1:correct});
      }},el('svg',{width:18,height:18,viewBox:'0 0 24 24',fill:'none',stroke:'currentColor',strokeWidth:2,strokeLinecap:'round',strokeLinejoin:'round','aria-hidden':true},el('path',{d:'M3 6h18M8 6V4h8v2M5 6l1 14h12l1-14M10 10v6M14 10v6'})))
     )),
     el(TextareaControl,{label:forgeT("Explanation shown after correct answer"),value:q.explanation||'',onChange:v=>setQ(i,{explanation:v})}),
     el('div',{className:'nvs-forge-practice-editor-actions'},
      el(Button,{variant:'secondary',onClick:()=>setQ(i,{choices:[...q.choices,'']})},forgeT("Add choice")),
      el(Button,{isDestructive:true,onClick:()=>{setClosed({});props.setAttributes({questions:qs.filter((_,k)=>k!==i)});}},forgeT("Delete question"))
     )
    )));
   });
   fields.push(el(Button,{key:'add',variant:'primary',onClick:()=>{setClosed(old=>({...old,[qs.length]:false}));props.setAttributes({questions:[...qs,defaultQuestion()]});}},forgeT("Add question")));
   fields.push(el('p',{key:'note'},forgeT("Students receive immediate feedback. No grades or results are stored.")));
   return el('div',useBlockProps({className:'nvs-forge-practice-editor',style:{border:'1px solid currentColor',borderRadius:10,padding:16}}),...fields);
  },save:function(){return null;}
 };
 registerBlockType('nvs-forge-lms/practice',settings);
})(window.wp);

})();
